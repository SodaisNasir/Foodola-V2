<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
require __DIR__ . '/vendor/autoload.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';
require 'PHPMailer-master/src/Exception.php';
include('../functions/stock.php');
include('../functions/email_templates.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

use Pusher\Pusher;
// Helper Function for Form-Data POST Request
function sendToPlaceOrderG($payload, $baseUrl)
{

    $fullUrl = rtrim($baseUrl, '/') . '/API/place_order_g.php';

    $ch = curl_init($fullUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}
if ($_POST['token'] == 'as23rlkjadsnlkcj23qkjnfsDKJcnzdfb3353ads54vd3favaeveavgbqaerbVEWDSC') {

    include('connection.php');

    $user_id = $_POST['user_id'];
    $Shipping_address = str_replace("undefined", "", $_POST['Shipping_address']);
    $Shipping_address_2 = str_replace("undefined", "", $_POST['Shipping_address_2']);
    $Shipping_city = str_replace("undefined", "", $_POST['Shipping_city']);
    $Shipping_area = str_replace("undefined", "", $_POST['Shipping_area']);
    $Shipping_state = str_replace("undefined", "", $_POST['Shipping_state']);
    $payment_type =  $_POST['payment_type'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = $_POST['transaction_id'];
    $order_type = $_POST['order_type'];
    $payment_status = $_POST['payment_status'];
    $addtional_notes = $_POST['addtional_notes'];
    $Shipping_postal_code = str_replace("undefined", "", $_POST['Shipping_postal_code']);
    $Shipping_cost = $_POST['Shipping_cost'];
    $order_total_price = number_format(($_POST['order_total_price'] + $Shipping_cost), 2);
    $order_datails  = json_decode($_POST['order_datails']);
    $total_netto_tax = $_POST['total_netto_tax'];
    $total_metto_tax = $_POST['total_metto_tax'] ?? 0.00;
    $branch_id = $_POST['branch_id'];
    $taskid = $_POST['task_id'] ?? 0;
    $platform = $_POST['platform'];
    $ordersheduletype = $_POST['ordersheduletype'];
    $sheduletime = $_POST['sheduletime'] . ":00";
    $wallet_balance = $_POST['wallet_balance'];
    $total_discount = $_POST['total_discount'];
    $user_name  = isset($_POST['user_name']) ? mysqli_real_escape_string($conn, $_POST['user_name']) : '';
    $user_email = isset($_POST['user_email']) ? mysqli_real_escape_string($conn, $_POST['user_email']) : '';
    $user_phone = isset($_POST['user_phone']) ? mysqli_real_escape_string($conn, $_POST['user_phone']) : '';
      $paymentmethod_charges = $_POST['paymentmethod_charges'];
    date_default_timezone_set('Europe/Berlin');


    $datetime = date('Y-m-d H:i:s', time());
    if ($payment_type == 'online') {
        if ($user_id && $wallet_balance) {
            $sql_check_wallet = "SELECT `amount` FROM `users` WHERE `id` = '$user_id'";
            $result_check_wallet = mysqli_query($conn, $sql_check_wallet);
            $row_wallet = mysqli_fetch_assoc($result_check_wallet);

            if ($row_wallet && isset($row_wallet['amount'])) {
                $current_balance = $row_wallet['amount'];

                if ($wallet_balance > $current_balance) {
                    // If wallet balance is greater than available amount, show error
                    $response = [
                        "status" => false,
                        "Response_code" => 400,
                        "Message" => "Insufficient wallet balance"
                    ];


                    echo json_encode($response);
                    exit;
                }

                // Deduct the balance
                $sql_update_wallet = "UPDATE `users` SET `amount` = `amount` - $wallet_balance WHERE `id` = '$user_id'";
                mysqli_query($conn, $sql_update_wallet);



                // $transaction_message = "Abzug von €$wallet_balance vom Guthaben";
                // $english_message = "Deduction of €$wallet_balance from the balance.";

                $sql_msg = "SELECT `id`, `message_key`, `message_en`, `message_de` FROM `messages` WHERE `message_key` = 'deduct_wallet_balance'";
                $exec_sql_msg = mysqli_query($conn, $sql_msg);
                $data = mysqli_fetch_array($exec_sql_msg);


                $replacements = [
                    '{{wallet_balance}}' => $wallet_balance
                ];

                $message_en = str_replace(array_keys($replacements), array_values($replacements), $data['message_en']);
                $message_de = str_replace(array_keys($replacements), array_values($replacements), $data['message_de']);



                $rand_id  = rand(000000, 10000000);
                $sql = "INSERT INTO `tbl_transaction`(`user_id`, `transaction_id`, `amount`, `type`, `message`, `english_message`) VALUES ('$user_id', '$rand_id','$wallet_balance','debit','$message_de', '$message_en')";


                $ex_sql = mysqli_query($conn, $sql);
            } else {
                // If amount column is not found
                $response = [
                    "status" => false,
                    "Response_code" => 400,
                    "Message" => "Wallet balance not found"
                ];
                echo json_encode($response);
                exit;
            }
        }

        $sql_check = "SELECT `id` FROM `orders_zee` WHERE `transaction_id` = '$transaction_id'";
        $r_check = mysqli_query($conn, $sql_check);
        if (mysqli_num_rows($r_check) == 0) {
            $sql_ins = "INSERT INTO `orders_zee`(`user_id`, `status`, `payment_type`,
                `order_total_price`, `payment_status`, `Shipping_address`, `Shipping_address_2`,
                `Shipping_city`, `Shipping_area`, `Shipping_postal_code`, `Shipping_Cost`,
                `Shipping_state`, `addtional_notes` , `created_at`  , `payment_method` , `transaction_id` , `order_type`, `total_netto_tax`, `total_metto_tax`, `branch_id`, `platform`, `ordersheduletype`, `sheduletime`, `total_discount`, `user_name`, `user_email`, `user_phone`, `paymentmethod_charges`) VALUES 
                ('$user_id','neworder','$payment_type','$order_total_price','$payment_status','$Shipping_address',
                  '$Shipping_address_2','$Shipping_city','$Shipping_area','$Shipping_postal_code','$Shipping_cost',
                  '$Shipping_state','$addtional_notes' , '$datetime' , '$payment_method' , '$transaction_id' , '$order_type', '$total_netto_tax', '$total_metto_tax', '$branch_id', '$platform', '$ordersheduletype', '$sheduletime', '$total_discount','$user_name', '$user_email', '$user_phone', '$paymentmethod_charges')";
            $exec_sql_ins = mysqli_query($conn, $sql_ins);

            $last_id = $conn->insert_id;

            if ($exec_sql_ins) {

                $no_of_deal = 1;
                $department_list = [];
                $addedDepartments = []; // track added department IDs
                $clean_order_details = [];



                foreach ($order_datails as $details) {

                    $deal_id =  $details->deal_id;
                    $isDeal = $details->is_deal;
                    $deal_items_array = $details->deal_items;
                    $deal_qty = $details->quantity ?? 1;
                    $additionalNotes = mysqli_real_escape_string($conn, $details->additionalNotes);
                    $no_of_deal++;



                    if ($isDeal == "yes") {

                        $sql_getitems = "SELECT `deal_cost`, `deal_price` FROM `deals` WHERE `deal_id` = $deal_id";
                        $ex_get_items = mysqli_query($conn, $sql_getitems);
                        $Data = mysqli_fetch_array($ex_get_items);
                        $cost = $Data['deal_cost'] ?? 0;
                        $price = $Data['deal_price'] ?? 0;
                        $discount = 0;

                        $additional_discount = 0;

                        if (!empty($wallet_balance) && $order_total_price > 0) {

                            $product_total_price = $price;
                            foreach ($deal_items_array as $dealItem) {
                                $items_products = $dealItem->items_products ?? [];
                                foreach ($items_products as $itemsOfProducts) {
                                    $addons_array = $itemsOfProducts->addons ?? [];
                                    $types_array = $itemsOfProducts->types ?? [];
                                    $dressing_array = $itemsOfProducts->dressing ?? [];
                                    foreach ($addons_array as $addons) {
                                        $addonprice = isset($addons->as_price) ? (float)$addons->as_price : 0;
                                        $addonqty   = isset($addons->quantity) ? (int)$addons->quantity : 1;
                                        $isFreeInDeal = isset($addons->isFreeInDeal) ? (int)$addons->isFreeInDeal : 0;
                                        $freeQTY      = $isFreeInDeal == 1 ? (isset($addons->freeQTY) ? (int)$addons->freeQTY : 0) : 0;
                                        $product_total_price += ($addonprice * ($addonqty - $freeQTY));
                                    }
                                    foreach ($types_array as $types) {
                                            $types_price  = isset($types->price) ? (float)$types->price : 0;
                                            $product_total_price += $types_price;
                                    }
                                    foreach ($dressing_array as $dressing) {
                                            $dressing_price  = isset($dressing->price) ? (float)$dressing->price : 0;
                                            $product_total_price += $dressing_price;
                                    }
                                }
                                    
                            }
    
                            $totalinitial = ($order_total_price + $wallet_balance) - $Shipping_cost;
                            if ($totalinitial > 0) {
                                $ratio = $product_total_price / $totalinitial;
                                $additional_discount = round(($wallet_balance * $ratio), 2);
                            }
                        }

                        $additional_discount_inserted = 0;
                        $primary_ext_dept_id = null;

                        foreach ($deal_items_array as $itemsOfDeals) {
                            $item_id = $itemsOfDeals->item_id;
                            $items_products = $itemsOfDeals->items_products ?? [];

                            foreach ($items_products as &$itemsOfProducts) {
                                $product_id = $itemsOfProducts->prod_id;
                                $addons_array = $itemsOfProducts->addons ?? [];
                                $types_array = $itemsOfProducts->types ?? [];
                                $dressing_array = $itemsOfProducts->dressing ?? [];
                                $is_free = $itemsOfProducts->is_free ?? 0;

                                $tyy_pes = mysqli_real_escape_string($conn, json_encode($types_array, JSON_UNESCAPED_UNICODE));
                                $dress_ing = mysqli_real_escape_string($conn, json_encode($dressing_array, JSON_UNESCAPED_UNICODE));
                                $add_oon = mysqli_real_escape_string($conn, json_encode($addons_array, JSON_UNESCAPED_UNICODE));

                                $sql_getpro = "SELECT * FROM `products` WHERE `id` = '$product_id'";
                                $ex_get_pro = mysqli_query($conn, $sql_getpro);
                                $product = mysqli_fetch_array($ex_get_pro);

                                $pro_name = mysqli_real_escape_string($conn, $product['name'] ?? '');
                                $pro_decs = mysqli_real_escape_string($conn, $product['description'] ?? '');
                                $pro_price = mysqli_real_escape_string($conn, $product['price'] ?? 0);
                                $pro_discount = 0;

                                if ($additional_discount_inserted === 1) {
                                    $additional_discount = 0;
                                    $price = 0;
                                    $cost = 0;
                                }

                                $sql_deal = "INSERT INTO `order_details_zee`(`order_id`, `deal_id`, `deal_item_id`, `product_id`,`product_name`,`product_description`,`additional_notes`, `addons`,`types`, `dressing` , `cost` , `price` , `discount_percent` , `no_of_deal` , `created_at`,`additional_discount`,`is_free`, `qty` )
                         VALUES ('$last_id','$deal_id','$item_id','$product_id','$pro_name', '$pro_decs','$additionalNotes','$add_oon','$tyy_pes','$dress_ing' , '$cost', '$price', '$pro_discount','$no_of_deal', '$datetime', '$additional_discount', '$is_free', 1)";
                                $exec_sql_deal = mysqli_query($conn, $sql_deal);

                                $additional_discount_inserted = 1;

                                // Deduct stock for deal products
                                deductStock($conn, $product_id, $deal_qty, $last_id);

                                // Fetch departments for this product
                                $sub_category_id = intval($product['sub_category_id'] ?? 0);
                                $sql_department = "SELECT id, department_name, external_department_id FROM departments WHERE status = 'active' 
                                    AND sub_category_ids REGEXP '(^|[^0-9])" . $sub_category_id . "([^0-9]|$)';";
                                $res_dep = mysqli_query($conn, $sql_department);

                                $current_ext_dept_id = null;

                                if ($res_dep && mysqli_num_rows($res_dep) > 0) {
                                    while ($dep = mysqli_fetch_assoc($res_dep)) {
                                        if (!$current_ext_dept_id) {
                                            $current_ext_dept_id = $dep['external_department_id'];
                                            if (!$primary_ext_dept_id) {
                                                $primary_ext_dept_id = $current_ext_dept_id;
                                            }
                                        }

                                        if (in_array($dep['id'], $addedDepartments)) {
                                            continue;
                                        }

                                        $department_list[] = [
                                            "department_id" => $dep['id'],
                                            "department_name" => $dep['department_name'],
                                            "external_department_id" => $dep['external_department_id']
                                        ];
                                        $addedDepartments[] = $dep['id'];
                                    }
                                }

                                // Fetch Recipe Details
                                $sql_getrecipe = "SELECT `id`, `external_recipe_id` FROM `recipes` WHERE `product_id` = '$product_id'";
                                $exec_sql_getrecipe = mysqli_query($conn, $sql_getrecipe);
                                $recipe = mysqli_fetch_array($exec_sql_getrecipe);

                                // Enrich product info inside deal_items array
                                $itemsOfProducts->product_name        = $product['name'] ?? '';
                                $itemsOfProducts->product_description = $product['description'] ?? '';
                                $itemsOfProducts->external_recipe_id  = $recipe['external_recipe_id'] ?? null;
                                $itemsOfProducts->department_id       = $current_ext_dept_id;
                                $itemsOfProducts->sub_category_id    = $sub_category_id;
                            }
                            unset($itemsOfProducts);
                        }

                        // PARENT API PAYLOAD BUILD
                        $envQuery = mysqli_query($conn, "SELECT `key_name`, `key_value` FROM `enviroments` WHERE `key_name` IN ('parent_shop_url', 'shop_access_token')");
                        $envData = [];
                        while ($row = mysqli_fetch_assoc($envQuery)) {
                            $envData[$row['key_name']] = $row['key_value'];
                        }

                        $base_url     = $envData['parent_shop_url'] ?? '';
                        $access_token = $envData['shop_access_token'] ?? '';

                        if (!empty($base_url) && !empty($access_token)) {
                            $clean_order_details[] = [
                                "id"              => $deal_id,
                                "recipe_id"       => null,
                                "department_id"   => $primary_ext_dept_id,
                                "sub_category_id" => null,
                                "name"            => $details->name ?? 'Deal',
                                "description"     => $details->description ?? '',
                                "price"           => $details->deal_price ?? $Data['deal_price'] ?? 0,
                                "cost"            => $details->deal_cost ?? $Data['deal_cost'] ?? 0,
                                "quantity"        => $deal_qty,
                                "is_deal"         => "yes",
                                "deal_id"         => $deal_id,
                                "deal_items"      => $deal_items_array,
                                "additionalNotes" => $additionalNotes,
                                "is_free"         => 0,
                                "addons"          => $details->addons ?? [],
                                "types"           => $details->types ?? [],
                                "dressing"        => $details->dressing ?? [],
                            ];
                        }
                    } else {



                        $product_id = $details->id;

                        $sql_getitems = "SELECT `cost` , `price` , `discount`, `name`, `description`, `sub_category_id` FROM `products` WHERE `id` = $product_id";
                        $ex_get_items = mysqli_query($conn, $sql_getitems);
                        $Data = mysqli_fetch_array($ex_get_items);
                        $cost = $Data['cost'];
                        $price = $Data['price'];
                        $discount = $Data['discount'];
                        $pro_name = mysqli_real_escape_string($conn, $Data['name']);
                        $pro_decs = mysqli_real_escape_string($conn, $Data['description']);
                        $pro_subcategory_id = mysqli_real_escape_string($conn, $Data['sub_category_id']);


                        $quantity = $details->quantity;
                        $addons_array = $details->addons;
                        $types_array = $details->types;
                        $dressing_array = $details->dressing;
                        $is_free = $details->is_free;
                        $additionalNotes = mysqli_real_escape_string($conn, $details->additionalNotes);

                        $add_oons = (json_encode(($addons_array)));
                        $addonarray = array();
                        $addonsTotal = 0;
                        foreach ($addons_array as $ao) {
                            $as_id = $ao->as_id;
                            $sql_fetch_name = "SELECT `as_name` FROM `addon_sublist` WHERE `as_id` = $as_id";
                            mysqli_set_charset($conn, "utf8");
                            $r = mysqli_query($conn, $sql_fetch_name);
                            $data_addon = mysqli_fetch_array($r);

                            $addonprice = (float)($ao->as_price ?? 0);
                            $addonqty   = (int)($ao->quantity ?? 0);
                            $isFreeInDeal = isset($ao->isFreeInDeal) ? (int)$ao->isFreeInDeal : 0;
                            $freeQTY      = $isFreeInDeal == 1 ? (isset($ao->freeQTY) ? (int)$ao->freeQTY : 0) : 0;
                            $addonsTotal += $addonprice * $addonqty;

                            $temp = [
                            "ao_id" => $ao->ao_id,
                            "ao_title" => $ao->ao_title,
                            "as_id" => $ao->as_id,
                            "as_name" =>  trim($data_addon['as_name']),
                            "as_price" =>  $ao->as_price,
                            "sum" => $ao->sum,
                            "quantity" => $ao->quantity,
                            "freeQTY" => $ao->freeQTY,
                            "isFreeInDeal" => $ao->isFreeInDeal,
                            "is_free" => $ao->is_free

                            ];
                            array_push($addonarray, $temp);
                        }
                        
                        foreach ($types_array as $types) {
                                        $types_price  = isset($types->price) ? (float)$types->price : 0;
                                        $addonsTotal += $types_price;
                        }
                        foreach ($dressing_array as $dressing) {
                                $dressing_price  = isset($dressing->price) ? (float)$dressing->price : 0;
                                $addonsTotal += $dressing_price;
                        }

                        $tyy_pes = mysqli_real_escape_string($conn, json_encode($types_array, JSON_UNESCAPED_UNICODE));
                        $dress_ing = mysqli_real_escape_string($conn, json_encode($dressing_array, JSON_UNESCAPED_UNICODE));
                        $add_oon = mysqli_real_escape_string($conn, json_encode($addonarray, JSON_UNESCAPED_UNICODE));




                        $additional_discount = 0;

                        if (!empty($wallet_balance) && $order_total_price > 0) {

                            $quantity = $details->quantity;

                            $product_total_price = ($price * $quantity  - ($discount / 100 * ($price * $quantity))) + $addonsTotal;



                            $totalinitial = ($order_total_price + $wallet_balance) - $Shipping_cost;
                            $ratio = $product_total_price / $totalinitial;
                            $additional_discount = round(($wallet_balance * $ratio), 2);
                        }

                        $sql_deal = "INSERT INTO `order_details_zee`(`order_id`, `product_id`,`product_name`, `product_description`,`additional_notes`, `qty` ,`addons`,`types`, `dressing` , `cost` , `price` , `discount_percent`,`additional_discount`,`is_free`)
                                VALUES ('$last_id','$product_id','$pro_name', '$pro_decs','$additionalNotes','$quantity','$add_oon','$tyy_pes','$dress_ing' , '$cost' , '$price' , '$discount', '$additional_discount', '$is_free' )";
                        $exec_sql_deal = mysqli_query($conn, $sql_deal);





                        // Deduct stock
                        deductStock($conn, $product_id, $quantity, $last_id);


                        $sql_department = "SELECT id, department_name, external_department_id 
                   FROM departments 
                   WHERE status = 'active' 
                     AND sub_category_ids REGEXP '(^|[^0-9])" . intval($pro_subcategory_id) . "([^0-9]|$)';";
                        $res_dep = mysqli_query($conn, $sql_department);

                        $current_ext_dept_id = null;

                        if ($res_dep && mysqli_num_rows($res_dep) > 0) {
                            while ($dep = mysqli_fetch_assoc($res_dep)) {
                                if (!$current_ext_dept_id) {
                                    $current_ext_dept_id = $dep['external_department_id'];
                                }

                                if (in_array($dep['id'], $addedDepartments)) {
                                    continue;
                                }

                                $department_list[] = [
                                    "department_id" => $dep['id'],
                                    "department_name" => $dep['department_name'],
                                    "external_department_id" => $dep['external_department_id']
                                ];
                                $addedDepartments[] = $dep['id'];
                            }
                        }

                        $envQuery = mysqli_query($conn, "SELECT `key_name`, `key_value` FROM `enviroments` WHERE `key_name` IN ('parent_shop_url', 'shop_access_token')");

                        $envData = [];
                        while ($row = mysqli_fetch_assoc($envQuery)) {
                            $envData[$row['key_name']] = $row['key_value'];
                        }

                        $base_url = $envData['parent_shop_url'] ?? '';
                        $access_token = $envData['shop_access_token'] ?? '';

                        // External API payload uses raw arrays
                        if (!empty($base_url) && !empty($access_token)) {
                            $sql_getrecipe = "SELECT `id`, `external_recipe_id` FROM `recipes` WHERE `product_id` = '$product_id'";
                            $exec_sql_getrecipe = mysqli_query($conn, $sql_getrecipe);
                            $recipe = mysqli_fetch_array($exec_sql_getrecipe);


                            $clean_order_details[] = [
                                "id"              => $product_id,
                                "recipe_id"       => $recipe['external_recipe_id'] ?? null,
                                "department_id"   => $current_ext_dept_id ?? null,
                                "sub_category_id" => $pro_subcategory_id,
                                "name"            => $Data['name'] ?? '',
                                "description"     => $Data['description'] ?? '',
                                "price"           => $price,
                                "cost"            => $cost,
                                "quantity"        => $quantity,
                                "is_deal"         => $isDeal,
                                "deal_id"         => $details->deal_id ?? null,
                                "deal_items"      => $details->deal_items ?? [],
                                "additionalNotes" => $details->additionalNotes ?? '',
                                "is_free"         => $is_free,
                                "addons"          => $details->addons ?? [],
                                "types"           => $details->types ?? [],
                                "dressing"        => $details->dressing ?? [],
                            ];
                        }
                    }
                }
                // 5. Send External cURL Payload (Once Per Order)
                if (!empty($base_url) && !empty($access_token) && !empty($clean_order_details)) {
                    if ($user_id) {
                        $sql_u = "SELECT `name`, `email`, `phone` FROM `users` WHERE `id` = '$user_id'";
                        $res_u = mysqli_query($conn, $sql_u);
                        $user_data = mysqli_fetch_assoc($res_u);
                    } else {
                        $user_data = [
                            'name' => $user_name,
                            'email' => $user_email,
                            'phone' => $user_phone
                        ];
                    }

                    $external_payload = [
                        'access_token'         => $access_token,
                        'user_name'            => $user_data['name'] ?? '',
                        'user_email'           => $user_data['email'] ?? '',
                        'user_phone'           => $user_data['phone'] ?? '',
                        'Shipping_address_2'   => $Shipping_address_2,
                        'Shipping_city'        => $Shipping_city,
                        'Shipping_area'        => $Shipping_area,
                        'Shipping_postal_code' => $Shipping_postal_code,
                        'Shipping_cost'        => $Shipping_cost,
                        'payment_method'       => $payment_method,
                        'order_type'           => $order_type,
                        'payment_status'       => $payment_status,
                        'payment_type'         => $payment_type,
                        'addtional_notes'      => $addtional_notes,
                        'order_datails'        => json_encode($clean_order_details, JSON_UNESCAPED_UNICODE),
                        'total_netto_tax'      => $total_netto_tax,
                        'total_metto_tax'      => $total_metto_tax,
                        'branch_id'            => $branch_id,
                        'order_total_price'    => $_POST['order_total_price'] ?? '',
                        'total_discount'       => $total_discount,
                        'platform'             => $platform,
                        'child_order_id'       => $child_order_id
                    ];

                    sendToPlaceOrderG($external_payload, $base_url);
                }

                if ($exec_sql_deal) {
                    // Send notification to user (already done)
                    $data_array = array();
                    $order_info = array();

                    // $data = ["status" => true, "Response_code" => 200, "Message" => "Order has been placed.", "Order_id" => $last_id];

                    $sql_msg = "SELECT `id`, `message_key`, `message_en`, `message_de` FROM `messages` WHERE `message_key` = 'order_success'";
                    $exec_sql_msg = mysqli_query($conn, $sql_msg);
                    $data = mysqli_fetch_array($exec_sql_msg);

                    // Replace placeholders like {{id}} with actual values
                    $replacements = [
                        '{{order_id}}' => $last_id
                    ];

                    $message_en = str_replace(array_keys($replacements), array_values($replacements), $data['message_en']);
                    $message_de = str_replace(array_keys($replacements), array_values($replacements), $data['message_de']);


                    $data = ["status" => true, "Response_code" => 200, "message_en" => $message_en, "message_de" => $message_de, "order_id" => $last_id];


                    array_push($data_array, $data);
                    echo json_encode($data_array);

                    if ($user_id) {

                        // Insert into notifications table
                        $insert_noti_details = "INSERT INTO `notification`( `user_id`, `content`, `purpose`) VALUES ('$user_id','Ihre Bestellung wurde erfolgreich aufgegeben','order')";
                        mysqli_query($conn, $insert_noti_details);

                        // Fetch user notification token
                        $sqltaskMembers = "SELECT orders.id , users.name, users.notification_token FROM `orders_zee` AS orders INNER JOIN users AS users On users.id = orders.user_id WHERE orders.id = $last_id";
                        $taskMembers = mysqli_query($conn, $sqltaskMembers);
                        $playerId = [];
                        $user_name = "";

                        while ($row = mysqli_fetch_array($taskMembers)) {
                            $order_id =  $row['id'];
                            $user_name = $row['name'];
                            if (!empty($row['notification_token'])) {
                                $playerId[] = $row['notification_token'];
                            }
                        }

                        // ✅ Fetch admin notification tokens
                        $adminTokens = [];
                        $select_admin_sql = "SELECT `notification_token` FROM `users` WHERE `role_id` = '1'";
                        $admin_result = mysqli_query($conn, $select_admin_sql);

                        while ($admin_row = mysqli_fetch_assoc($admin_result)) {
                            if (!empty($admin_row['notification_token'])) {
                                $adminTokens[] = $admin_row['notification_token'];
                            }
                        }

                        // ✅ Merge user and admin tokens
                        $allRecipients = array_merge($playerId, $adminTokens);

                        // ✅ Build OneSignal payload
                        $content = array(
                            "en" => 'Ihre Bestellnummer: ' . $last_id . ' im Wert von ' . ($order_total_price + $Shipping_cost) . '€ wurde erfolgreich aufgegeben und wird in den nächsten 45 bis 60 Minuten geliefert.'
                        );

                        $fields = array(
                            'app_id' => $ONE_SIGNAL_APP_ID,
                            'include_player_ids' => $allRecipients,
                            'data' => array("foo" => "NewMassage", "Id" => $taskid),
                            'large_icon' => "ic_launcher_round.png",
                            'contents' => $content
                        );

                        $fields = json_encode($fields);

                        // Send notification using cURL
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
                        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                            'Content-Type: application/json; charset=utf-8',
                            "Authorization: Basic $ONE_SIGNAL_AUTH_KEY"
                        ));
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
                        curl_setopt($ch, CURLOPT_HEADER, FALSE);
                        curl_setopt($ch, CURLOPT_POST, TRUE);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

                        $response = curl_exec($ch);
                        curl_close($ch);
                    }




                    $address = $Shipping_address . " " . $Shipping_address_2 . " " . $Shipping_city . " " . $Shipping_area . " " . $Shipping_state . " " . $Shipping_postal_code;

                    $order_info = [
                        'id' => $last_id,
                        'order_total_price' => $order_total_price,
                        'Shipping_Cost' => $Shipping_cost,
                        'address' => $address,
                        'additional_notes' => $additionalNotes,
                        'payment_type' => $payment_type,
                        'status' => "neworder",
                        'created_at' => $datetime,
                        'name' => $user_name ?? $_POST['user_name'],
                        'order_type' => $order_type,
                        "departments" => $department_list,
                    ];


                    try {
                        $options = [
                            'cluster' => 'mt1',  // e.g. 'mt1'
                            'useTLS'  => true
                        ];

                        $pusher = new Pusher(
                            $PUSHER_APP_KEY,    // App key 
                            $PUSHER_SECRET_KEY, // App secret 
                            $PUSHER_APP_ID,     // App ID 
                            $options
                        );

                        $channel = $CHANNEL_1; // Channel name dynamically based on user ID
                        $event   = 'new_order';
                        $data    = [
                            'order_id' => $last_id,
                            'order_data'  => $order_info,
                        ];

                        $response = $pusher->trigger($channel, $event, $data);

                        // if ($response) {
                        //     echo "Notification triggered successfully!";
                        // } else {
                        //     echo "Failed to trigger notification.";
                        // }

                    } catch (Exception $e) {
                        // error_log("Pusher error: " . $e->getMessage());
                        echo "Error triggering notification: " . $e->getMessage();
                    }






                    // sending mail to resturant owner

                    $mail = new PHPMailer(true);

                    try {

                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = $MAIL_USERNAME;
                        $mail->Password = $MAIL_PASSWORD;
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;

                        $mail->setFrom($FROM_EMAIL, $APP_NAME);
                        $mail->addAddress($ADMIN_EMAIL);

                        $mail->isHTML(true);



                        $mail->Subject = "New Order Received #{$last_id} – " . htmlspecialchars($APP_NAME);

                        $total_amount = $order_total_price - $Shipping_cost;
                        $user_name = $user_name ?? $_POST['user_name'];
                        $mail->Body = newOrderEmailTemplate($APP_NAME, $BASE_URL, $last_id, $user_name, $address, $total_amount, $Shipping_cost, $payment_type, $additionalNotes, $datetime, $LANG);

                        $mail->send();
                    } catch (Exception $e) {
                        $data = [
                            "status" => false,
                            "Response_code" => 500,
                            "Message" => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"
                        ];
                        // echo json_encode($data);
                    }
                }
            }
        } else {


            $data_array = array();
            $data = [
                "status" => true,
                "Response_code" => 200,
                "Message" => "Already existing ID."
            ];
            array_push($data_array, $data);
            echo json_encode($data_array);
        }
    } else {

        if ($user_id && $wallet_balance) {

            $sql_check_wallet = "SELECT `amount` FROM `users` WHERE `id` = '$user_id'";
            $result_check_wallet = mysqli_query($conn, $sql_check_wallet);
            $row_wallet = mysqli_fetch_assoc($result_check_wallet);

            if ($row_wallet && isset($row_wallet['amount'])) {
                $current_balance = $row_wallet['amount'];

                if ($wallet_balance > $current_balance) {
                    // If wallet balance is greater than available amount, show error
                    $response = [
                        "status" => false,
                        "Response_code" => 400,
                        "Message" => "Insufficient wallet balance"
                    ];
                    echo json_encode($response);
                    exit;
                }

                // Deduct the balance
                $sql_update_wallet = "UPDATE `users` SET `amount` = `amount` - $wallet_balance WHERE `id` = '$user_id'";
                mysqli_query($conn, $sql_update_wallet);

                // $transaction_message = "Abzug von €$wallet_balance vom Guthaben";
                //  $english_message = "Deduction of €$wallet_balance from the balance.";

                $sql_msg = "SELECT `id`, `message_key`, `message_en`, `message_de` FROM `messages` WHERE `message_key` = 'deduct_wallet_balance'";
                $exec_sql_msg = mysqli_query($conn, $sql_msg);
                $data = mysqli_fetch_array($exec_sql_msg);

                $replacements = [
                    '{{wallet_balance}}' => $wallet_balance
                ];

                $message_en = str_replace(array_keys($replacements), array_values($replacements), $data['message_en']);
                $message_de = str_replace(array_keys($replacements), array_values($replacements), $data['message_de']);


                $rand_id  = rand(000000, 10000000);

                $sql = "INSERT INTO `tbl_transaction`(`user_id`, `transaction_id`, `amount`, `type`, `message`, `english_message`) VALUES ('$user_id', '$rand_id','$wallet_balance','debit','$message_de', '$message_en')";
                $ex_sql = mysqli_query($conn, $sql);
            } else {
                // If amount column is not found
                $response = [
                    "status" => false,
                    "Response_code" => 400,
                    "Message" => "Wallet balance not found"
                ];
                echo json_encode($response);
                exit;
            }
        }


        $sql_ins = "INSERT INTO `orders_zee`(`user_id`, `status`, `payment_type`,
                `order_total_price`, `payment_status`, `Shipping_address`, `Shipping_address_2`,
                `Shipping_city`, `Shipping_area`, `Shipping_postal_code`, `Shipping_Cost`,
                `Shipping_state`, `addtional_notes` , `created_at`  , `payment_method` , `transaction_id` , `order_type`, `total_netto_tax`, `total_metto_tax`, `branch_id`, `platform`, `ordersheduletype`, `sheduletime`, `total_discount`,`user_name`, `user_email`, `user_phone`,`paymentmethod_charges`) VALUES 
                ('$user_id','neworder','$payment_type','$order_total_price','$payment_status','$Shipping_address',
                  '$Shipping_address_2','$Shipping_city','$Shipping_area','$Shipping_postal_code','$Shipping_cost',
                  '$Shipping_state','$addtional_notes' , '$datetime' , '$payment_method' , '$transaction_id' , '$order_type', '$total_netto_tax', '$total_metto_tax', '$branch_id', '$platform', '$ordersheduletype', '$sheduletime', '$total_discount', '$user_name', '$user_email', '$user_phone', '$paymentmethod_charges')";
        $exec_sql_ins = mysqli_query($conn, $sql_ins);

        $last_id = $conn->insert_id;

        if ($exec_sql_ins) {

            $no_of_deal = 1;
            $department_list = [];
            $addedDepartments = []; // track added department IDs
            $clean_order_details = [];


            $total_products_price = 0;

            foreach ($order_datails as $details) {

                // -------- NORMAL PRODUCT --------
                if ($details->is_deal !== "yes") {

                    $pro_id = $details->id;
                    $qty    = $details->quantity;

                    $sql = "SELECT price FROM products WHERE id = $pro_id";
                    $res = mysqli_query($conn, $sql);
                    $row = mysqli_fetch_assoc($res);

                    $total_products_price += ($row['price'] * $qty);
                }

                // -------- DEAL (ITEM PRODUCTS) --------
                if ($details->is_deal === "yes") {

                    foreach ($details->deal_items as $dealItem) {

                        foreach ($dealItem->items_products as $product) {

                            $prod_id = $product->prod_id;
                            $qty     = $details->quantity ?? 1;

                            $sql = "SELECT price FROM products WHERE id = $prod_id";
                            $res = mysqli_query($conn, $sql);
                            $row = mysqli_fetch_assoc($res);

                            $total_products_price += ($row['price'] * $qty);
                        }
                    }
                }
            }


            foreach ($order_datails as $details) {

                $deal_id =  $details->deal_id;
                $isDeal = $details->is_deal;
                $deal_items_array = $details->deal_items;
                $deal_qty = $details->quantity ?? 1;
                $additionalNotes = mysqli_real_escape_string($conn, $details->additionalNotes);




                $no_of_deal++;
                if ($isDeal == "yes") {

                    $sql_getitems = "SELECT `deal_cost`, `deal_price` FROM `deals` WHERE `deal_id` = $deal_id";
                    $ex_get_items = mysqli_query($conn, $sql_getitems);
                    $Data = mysqli_fetch_array($ex_get_items);
                    $cost = $Data['deal_cost'] ?? 0;
                    $price = $Data['deal_price'] ?? 0;
                    $discount = 0;

                    $additional_discount = 0;

                    if (!empty($wallet_balance) && $order_total_price > 0) {

                        $product_total_price = $price;
                        foreach ($deal_items_array as $dealItem) {
                            $items_products = $dealItem->items_products ?? [];
                            foreach ($items_products as $itemsOfProducts) {
                                $addons_array = $itemsOfProducts->addons ?? [];
                                $types_array = $itemsOfProducts->types ?? [];
                                $dressing_array = $itemsOfProducts->dressing ?? [];
                                foreach ($addons_array as $addons) {
                                    $addonprice = isset($addons->as_price) ? (float)$addons->as_price : 0;
                                    $addonqty   = isset($addons->quantity) ? (int)$addons->quantity : 1;
                                    $isFreeInDeal = isset($addons->isFreeInDeal) ? (int)$addons->isFreeInDeal : 0;
                                    $freeQTY      = $isFreeInDeal == 1 ? (isset($addons->freeQTY) ? (int)$addons->freeQTY : 0) : 0;
                                    $product_total_price += ($addonprice * ($addonqty - $freeQTY));
                                }
                                foreach ($types_array as $types) {
                                        $types_price  = isset($types->price) ? (float)$types->price : 0;
                                        $product_total_price += $types_price;
                                }
                                foreach ($dressing_array as $dressing) {
                                        $dressing_price  = isset($dressing->price) ? (float)$dressing->price : 0;
                                        $product_total_price += $dressing_price;
                                }
                            }
                                
                        }

                        $totalinitial = ($order_total_price + $wallet_balance) - $Shipping_cost;
                        if ($totalinitial > 0) {
                            $ratio = $product_total_price / $totalinitial;
                            $additional_discount = round(($wallet_balance * $ratio), 2);
                        }
                    }

                    $additional_discount_inserted = 0;
                    $primary_ext_dept_id = null;

                    foreach ($deal_items_array as $itemsOfDeals) {
                        $item_id = $itemsOfDeals->item_id;
                        $items_products = $itemsOfDeals->items_products ?? [];

                        foreach ($items_products as &$itemsOfProducts) {
                            $product_id = $itemsOfProducts->prod_id;
                            $addons_array = $itemsOfProducts->addons ?? [];
                            $types_array = $itemsOfProducts->types ?? [];
                            $dressing_array = $itemsOfProducts->dressing ?? [];
                            $is_free = $itemsOfProducts->is_free ?? 0;

                            $tyy_pes = mysqli_real_escape_string($conn, json_encode($types_array, JSON_UNESCAPED_UNICODE));
                            $dress_ing = mysqli_real_escape_string($conn, json_encode($dressing_array, JSON_UNESCAPED_UNICODE));
                            $add_oon = mysqli_real_escape_string($conn, json_encode($addons_array, JSON_UNESCAPED_UNICODE));

                            $sql_getpro = "SELECT * FROM `products` WHERE `id` = '$product_id'";
                            $ex_get_pro = mysqli_query($conn, $sql_getpro);
                            $product = mysqli_fetch_array($ex_get_pro);

                            $pro_name = mysqli_real_escape_string($conn, $product['name'] ?? '');
                            $pro_decs = mysqli_real_escape_string($conn, $product['description'] ?? '');
                            $pro_price = mysqli_real_escape_string($conn, $product['price'] ?? 0);
                            $pro_discount = 0;

                            if ($additional_discount_inserted === 1) {
                                $additional_discount = 0;
                                $price = 0;
                                $cost = 0;
                            }

                            $sql_deal = "INSERT INTO `order_details_zee`(`order_id`, `deal_id`, `deal_item_id`, `product_id`,`product_name`,`product_description`,`additional_notes`, `addons`,`types`, `dressing` , `cost` , `price` , `discount_percent` , `no_of_deal` , `created_at`,`additional_discount`,`is_free`, `qty` )
                         VALUES ('$last_id','$deal_id','$item_id','$product_id','$pro_name', '$pro_decs','$additionalNotes','$add_oon','$tyy_pes','$dress_ing' , '$cost', '$price', '$pro_discount','$no_of_deal', '$datetime', '$additional_discount', '$is_free', 1)";
                            $exec_sql_deal = mysqli_query($conn, $sql_deal);

                            $additional_discount_inserted = 1;

                            // Deduct stock for deal products
                            deductStock($conn, $product_id, $deal_qty, $last_id);

                            // Fetch departments for this product
                            $sub_category_id = intval($product['sub_category_id'] ?? 0);
                            $sql_department = "SELECT id, department_name, external_department_id FROM departments WHERE status = 'active' 
            AND sub_category_ids REGEXP '(^|[^0-9])" . $sub_category_id . "([^0-9]|$)';";
                            $res_dep = mysqli_query($conn, $sql_department);

                            $current_ext_dept_id = null;

                            if ($res_dep && mysqli_num_rows($res_dep) > 0) {
                                while ($dep = mysqli_fetch_assoc($res_dep)) {
                                    if (!$current_ext_dept_id) {
                                        $current_ext_dept_id = $dep['external_department_id'];
                                        if (!$primary_ext_dept_id) {
                                            $primary_ext_dept_id = $current_ext_dept_id;
                                        }
                                    }

                                    if (in_array($dep['id'], $addedDepartments)) {
                                        continue;
                                    }

                                    $department_list[] = [
                                        "department_id" => $dep['id'],
                                        "department_name" => $dep['department_name'],
                                        "external_department_id" => $dep['external_department_id']
                                    ];
                                    $addedDepartments[] = $dep['id'];
                                }
                            }

                            // Fetch Recipe Details
                            $sql_getrecipe = "SELECT `id`, `external_recipe_id` FROM `recipes` WHERE `product_id` = '$product_id'";
                            $exec_sql_getrecipe = mysqli_query($conn, $sql_getrecipe);
                            $recipe = mysqli_fetch_array($exec_sql_getrecipe);

                            // Enrich product info inside deal_items array
                            $itemsOfProducts->product_name        = $product['name'] ?? '';
                            $itemsOfProducts->product_description = $product['description'] ?? '';
                            $itemsOfProducts->external_recipe_id  = $recipe['external_recipe_id'] ?? null;
                            $itemsOfProducts->department_id       = $current_ext_dept_id;
                            $itemsOfProducts->sub_category_id    = $sub_category_id;
                        }
                        unset($itemsOfProducts);
                    }

                    // PARENT API PAYLOAD BUILD
                    $envQuery = mysqli_query($conn, "SELECT `key_name`, `key_value` FROM `enviroments` WHERE `key_name` IN ('parent_shop_url', 'shop_access_token')");
                    $envData = [];
                    while ($row = mysqli_fetch_assoc($envQuery)) {
                        $envData[$row['key_name']] = $row['key_value'];
                    }

                    $base_url     = $envData['parent_shop_url'] ?? '';
                    $access_token = $envData['shop_access_token'] ?? '';

                    if (!empty($base_url) && !empty($access_token)) {
                        $clean_order_details[] = [
                            "id"              => $deal_id,
                            "recipe_id"       => null,
                            "department_id"   => $primary_ext_dept_id,
                            "sub_category_id" => null,
                            "name"            => $details->name ?? 'Deal',
                            "description"     => $details->description ?? '',
                            "price"           => $details->deal_price ?? $Data['deal_price'] ?? 0,
                            "cost"            => $details->deal_cost ?? $Data['deal_cost'] ?? 0,
                            "quantity"        => $deal_qty,
                            "is_deal"         => "yes",
                            "deal_id"         => $deal_id,
                            "deal_items"      => $deal_items_array,
                            "additionalNotes" => $additionalNotes,
                            "is_free"         => 0,
                            "addons"          => $details->addons ?? [],
                            "types"           => $details->types ?? [],
                            "dressing"        => $details->dressing ?? [],
                        ];
                    }
                } else {
                    $product_id = $details->id;

                    $sql_getitems = "SELECT `cost` , `price` , `discount`, `name`, `description`, `sub_category_id` FROM `products` WHERE `id` = $product_id";
                    $ex_get_items = mysqli_query($conn, $sql_getitems);
                    $Data = mysqli_fetch_array($ex_get_items);
                    $cost = $Data['cost'];
                    $price = $Data['price'];
                    $discount = $Data['discount'];
                    $pro_name = mysqli_real_escape_string($conn, $Data['name']);
                    $pro_decs = mysqli_real_escape_string($conn, $Data['description']);
                    $pro_subcategory_id = mysqli_real_escape_string($conn, $Data['sub_category_id']);


                    $quantity = $details->quantity;
                    $addons_array = $details->addons;
                    $types_array = $details->types;
                    $dressing_array = $details->dressing;
                    $additionalNotes = mysqli_real_escape_string($conn, $details->additionalNotes);
                    $is_free = $details->is_free;

                    $add_oons = (json_encode(($addons_array)));
                    $addonarray = array();
                    $addonsTotal = 0;
                    foreach ($addons_array as $ao) {
                        $as_id = $ao->as_id;
                        $sql_fetch_name = "SELECT `as_name` FROM `addon_sublist` WHERE `as_id` = $as_id";
                        mysqli_set_charset($conn, "utf8");
                        $r = mysqli_query($conn, $sql_fetch_name);
                        $data_addon = mysqli_fetch_array($r);

                        $addonprice = (float)($ao->as_price ?? 0);
                        $addonqty   = (int)($ao->quantity ?? 0);
                        $isFreeInDeal = isset($ao->isFreeInDeal) ? (int)$ao->isFreeInDeal : 0;
                        $freeQTY      = $isFreeInDeal == 1 ? (isset($ao->freeQTY) ? (int)$ao->freeQTY : 0) : 0;
                        $addonsTotal += $addonprice * ($addonqty - $freeQTY);



                        $temp = [
                            "ao_id" => $ao->ao_id,
                            "ao_title" => $ao->ao_title,
                            "as_id" => $ao->as_id,
                            "as_name" =>  trim($data_addon['as_name']),
                            "as_price" =>  $ao->as_price,
                            "sum" => $ao->sum,
                            "quantity" => $ao->quantity,
                            "freeQTY" => $ao->freeQTY,
                            "isFreeInDeal" => $ao->isFreeInDeal,
                            "is_free" => $ao->is_free
                            

                        ];
                        array_push($addonarray, $temp);
                    }
                    foreach ($types_array as $types) {
                                        $types_price  = isset($types->price) ? (float)$types->price : 0;
                                        $addonsTotal += $types_price;
                    }
                    foreach ($dressing_array as $dressing) {
                            $dressing_price  = isset($dressing->price) ? (float)$dressing->price : 0;
                            $addonsTotal += $dressing_price;
                    }
                    
                
                                
                    

                    $tyy_pes = mysqli_real_escape_string($conn, json_encode($types_array, JSON_UNESCAPED_UNICODE));
                    $dress_ing = mysqli_real_escape_string($conn, json_encode($dressing_array, JSON_UNESCAPED_UNICODE));
                    $add_oon = mysqli_real_escape_string($conn, json_encode($addonarray, JSON_UNESCAPED_UNICODE));

                    $additional_discount = 0;



                    if (!empty($wallet_balance) && $order_total_price > 0) {
                        $quantity = $details->quantity;
                        $product_total_price = ($price * $quantity  - ($discount / 100 * ($price * $quantity))) + $addonsTotal;
                        $totalinitial = ($order_total_price + $wallet_balance) - $Shipping_cost;
                        $ratio = $product_total_price / $totalinitial;
                        $additional_discount = round(($wallet_balance * $ratio), 2);
                    }

                    $sql_deal = "INSERT INTO `order_details_zee`(`order_id`, `product_id`,`product_name`, `product_description`,`additional_notes`, `qty` ,`addons`,`types`, `dressing` , `cost` , `price` , `discount_percent`, `additional_discount`, `is_free`)
                                VALUES ('$last_id','$product_id','$pro_name', '$pro_decs','$additionalNotes','$quantity','$add_oon','$tyy_pes','$dress_ing' , '$cost' , '$price' , '$discount', '$additional_discount','$is_free' )";
                    $exec_sql_deal = mysqli_query($conn, $sql_deal);



                    // run deduct stock function
                    deductStock($conn, $product_id, $quantity, $last_id);


                    $sql_department = "SELECT id, department_name, external_department_id 
                   FROM departments 
                   WHERE status = 'active' 
                     AND sub_category_ids REGEXP '(^|[^0-9])" . intval($pro_subcategory_id) . "([^0-9]|$)';";
                    $res_dep = mysqli_query($conn, $sql_department);

                    $current_ext_dept_id = null;

                    if ($res_dep && mysqli_num_rows($res_dep) > 0) {
                        while ($dep = mysqli_fetch_assoc($res_dep)) {
                            if (!$current_ext_dept_id) {
                                $current_ext_dept_id = $dep['external_department_id'];
                            }

                            if (in_array($dep['id'], $addedDepartments)) {
                                continue;
                            }

                            $department_list[] = [
                                "department_id" => $dep['id'],
                                "department_name" => $dep['department_name'],
                                "external_department_id" => $dep['external_department_id']
                            ];
                            $addedDepartments[] = $dep['id'];
                        }
                    }

                    $envQuery = mysqli_query($conn, "SELECT `key_name`, `key_value` FROM `enviroments` WHERE `key_name` IN ('parent_shop_url', 'shop_access_token')");
                    $envData = [];
                    while ($row = mysqli_fetch_assoc($envQuery)) {
                        $envData[$row['key_name']] = $row['key_value'];
                    }
                    $base_url = $envData['parent_shop_url'] ?? '';
                    $access_token = $envData['shop_access_token'] ?? '';
                    // Build payload for external API
                    if (!empty($base_url) && !empty($access_token)) {
                        $sql_getrecipe = "SELECT `id`, `external_recipe_id` FROM `recipes` WHERE `product_id` = '$product_id'";
                        $exec_sql_getrecipe = mysqli_query($conn, $sql_getrecipe);
                        $recipe = mysqli_fetch_array($exec_sql_getrecipe);
                        $clean_order_details[] = [
                            "id"              => $product_id,
                            "recipe_id"       => $recipe['external_recipe_id'] ?? null,
                            "department_id"   => $current_ext_dept_id ?? null,
                            "sub_category_id" => $pro_subcategory_id,
                            "name"            => $pro_name,
                            "description"     => $pro_decs,
                            "price"           => $price,
                            "cost"            => $cost,
                            "quantity"        => $quantity,
                            "is_deal"         => $isDeal,
                            "deal_id"         => $details->deal_id ?? null,
                            "deal_items"      => $details->deal_items ?? [],
                            "additionalNotes" => $additionalNotes,
                            "is_free"         => $is_free,
                            "addons"          => $details->addons ?? [],
                            "types"           => $details->types ?? [],
                            "dressing"        => $details->dressing ?? []
                        ];
                    }
                }
            }


            // 5. Send External cURL Payload (Once Per Order)
            if (!empty($base_url) && !empty($access_token) && !empty($clean_order_details)) {
                if ($user_id) {
                    $sql_u = "SELECT `name`, `email`, `phone` FROM `users` WHERE `id` = '$user_id'";
                    $res_u = mysqli_query($conn, $sql_u);
                    $user_data = mysqli_fetch_assoc($res_u);
                } else {
                    $user_data = [
                        'name' => $user_name,
                        'email' => $user_email,
                        'phone' => $user_phone
                    ];
                }

                $external_payload = [
                    'access_token'         => $access_token,
                    'user_name'            => $user_data['name'] ?? '',
                    'user_email'           => $user_data['email'] ?? '',
                    'user_phone'           => $user_data['phone'] ?? '',
                    'Shipping_address_2'   => $Shipping_address_2,
                    'Shipping_city'        => $Shipping_city,
                    'Shipping_area'        => $Shipping_area,
                    'Shipping_postal_code' => $Shipping_postal_code,
                    'Shipping_cost'        => $Shipping_cost,
                    'payment_method'       => $payment_method,
                    'order_type'           => $order_type,
                    'payment_status'       => $payment_status,
                    'payment_type'         => $payment_type,
                    'addtional_notes'      => $addtional_notes,
                    'order_datails'        => json_encode($clean_order_details, JSON_UNESCAPED_UNICODE),
                    'total_netto_tax'      => $total_netto_tax,
                    'total_metto_tax'      => $total_metto_tax,
                    'branch_id'            => $branch_id,
                    'order_total_price'    => $_POST['order_total_price'] ?? '',
                    'total_discount'       => $total_discount,
                    'platform'             => $platform,
                    'child_order_id'       => $child_order_id
                ];

                sendToPlaceOrderG($external_payload, $base_url);
            }


            if ($exec_sql_deal) {


                $data_array = array();
                $order_info = array();
                // $data = ["status" => true, "Response_code" => 200, "Message" => "Order has been placed.", "Order_id" => $last_id];

                $sql_msg = "SELECT `id`, `message_key`, `message_en`, `message_de` FROM `messages` WHERE `message_key` = 'order_success'";
                $exec_sql_msg = mysqli_query($conn, $sql_msg);
                $data = mysqli_fetch_array($exec_sql_msg);

                // Replace placeholders like {{id}} with actual values
                $replacements = [
                    '{{order_id}}' => $last_id
                ];

                $message_en = str_replace(array_keys($replacements), array_values($replacements), $data['message_en']);
                $message_de = str_replace(array_keys($replacements), array_values($replacements), $data['message_de']);


                $data = ["status" => true, "Response_code" => 200, "message_en" => $message_en, "message_de" => $message_de, "order_id" => $last_id];






                array_push($data_array, $data);
                echo json_encode($data_array);

                if ($user_id) {

                    // Insert into notifications table
                    $insert_noti_details = "INSERT INTO `notification`( `user_id`, `content`, `purpose`) VALUES ('$user_id','Ihre Bestellung wurde erfolgreich aufgegeben','order')";
                    mysqli_query($conn, $insert_noti_details);

                    // Fetch user notification token
                    $sqltaskMembers = "SELECT orders.id , users.name, users.notification_token FROM `orders_zee` AS orders INNER JOIN users AS users On users.id = orders.user_id WHERE orders.id = $last_id";
                    $taskMembers = mysqli_query($conn, $sqltaskMembers);
                    $playerId = [];
                    $user_name = "";

                    while ($row = mysqli_fetch_array($taskMembers)) {
                        $order_id =  $row['id'];
                        $user_name = $row['name'];
                        if (!empty($row['notification_token'])) {
                            $playerId[] = $row['notification_token'];
                        }
                    }

                    // ✅ Fetch admin notification tokens
                    $adminTokens = [];
                    $select_admin_sql = "SELECT `notification_token` FROM `users` WHERE `role_id` = '1' AND `notification_token` IS NOT NULL";
                    $admin_result = mysqli_query($conn, $select_admin_sql);

                    while ($admin_row = mysqli_fetch_assoc($admin_result)) {
                        if (!empty($admin_row['notification_token'])) {
                            $adminTokens[] = $admin_row['notification_token'];
                        }
                    }

                    // ✅ Merge user and admin tokens
                    $allRecipients = array_merge($playerId, $adminTokens);

                    // ✅ Build OneSignal payload
                    $content = array(
                        "en" => 'Ihre Bestellnummer: ' . $last_id . ' im Wert von ' . ($order_total_price + $Shipping_cost) . '€ wurde erfolgreich aufgegeben und wird in den nächsten 45 bis 60 Minuten geliefert.'
                    );

                    $fields = array(
                        'app_id' => $ONE_SIGNAL_APP_ID,
                        'include_player_ids' => $allRecipients,
                        'data' => array("foo" => "NewMassage", "Id" => $taskid),
                        'large_icon' => "ic_launcher_round.png",
                        'contents' => $content
                    );

                    $fields = json_encode($fields);

                    // Send notification using cURL
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
                    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                        'Content-Type: application/json; charset=utf-8',
                        "Authorization: Basic $ONE_SIGNAL_AUTH_KEY"
                    ));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
                    curl_setopt($ch, CURLOPT_HEADER, FALSE);
                    curl_setopt($ch, CURLOPT_POST, TRUE);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

                    $response = curl_exec($ch);
                    curl_close($ch);
                }




                $address = $Shipping_address . " " . $Shipping_address_2 . " " . $Shipping_city . " " . $Shipping_area . " " . $Shipping_state . " " . $Shipping_postal_code;

                $order_info = [
                    'id' => $last_id,
                    'order_total_price' => $order_total_price,
                    'Shipping_Cost' => $Shipping_cost,
                    'address' => $address,
                    'additional_notes' => $additionalNotes,
                    'payment_type' => $payment_type,
                    'status' => "neworder",
                    'created_at' => $datetime,
                    'name' => $user_name ?? $_POST['user_name'],
                    'order_type' => $order_type,
                    'departments' => $department_list
                ];


                try {
                    $options = [
                        'cluster' => 'mt1',  // e.g. 'mt1'
                        'useTLS'  => true
                    ];

                    $pusher = new Pusher(
                        $PUSHER_APP_KEY,    // App key 
                        $PUSHER_SECRET_KEY, // App secret 
                        $PUSHER_APP_ID,     // App ID 
                        $options
                    );

                    $channel = $CHANNEL_1; // Channel name dynamically based on user ID
                    $event   = 'new_order';
                    $data    = [
                        'order_id' => $last_id,
                        'order_data'  => $order_info,
                    ];

                    $response = $pusher->trigger($channel, $event, $data);

                    // if ($response) {
                    //     echo "Notification triggered successfully!";
                    // } else {
                    //     echo "Failed to trigger notification.";
                    // }

                } catch (Exception $e) {
                    // error_log("Pusher error: " . $e->getMessage());
                    echo "Error triggering notification: " . $e->getMessage();
                }





                // sending mail to resturant owner

                $mail = new PHPMailer(true);

                try {

                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = $MAIL_USERNAME;
                    $mail->Password = $MAIL_PASSWORD;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;

                    $mail->setFrom($FROM_EMAIL, $APP_NAME);
                    $mail->addAddress($ADMIN_EMAIL);

                    $mail->isHTML(true);
                    $mail->Subject = "New Order Received #{$last_id} – " . htmlspecialchars($APP_NAME);
                    $total_amount = $order_total_price - $Shipping_cost;
                    $user_name = $user_name ?? $_POST['user_name'];
                    $mail->Body = newOrderEmailTemplate($APP_NAME, $BASE_URL, $last_id, $user_name, $address, $total_amount, $Shipping_cost, $payment_type, $additionalNotes, $datetime, $LANG);
                    $mail->send();
                } catch (Exception $e) {
                    $data = [
                        "status" => false,
                        "Response_code" => 500,
                        "Message" => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"
                    ];
                    // echo json_encode($data);
                }
            }
        }
    }
} else {
    $data = [
        "status" => false,
        "Response_code" => 403,
        "Message" => "Access denied"
    ];
    echo json_encode($data);
}
