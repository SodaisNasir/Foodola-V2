<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
require __DIR__ . '/../vendor/autoload.php';
require '../PHPMailer-master/src/PHPMailer.php';
require '../PHPMailer-master/src/SMTP.php';
require '../PHPMailer-master/src/Exception.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Pusher\Pusher;


header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");
include('../connection.php');
include('../../functions/stock.php');
include('../../functions/email_templates.php');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $user_id = $_POST['user_id'] ?? NULL;
  $name = $_POST['name'];
  $username = $_POST['user_name'];
  $phone = $_POST['phone'];
  $Shipping_address = $_POST['Shipping_address'];
  $Shipping_address_2 = $_POST['Shipping_address_2'];
  $Shipping_city = $_POST['city'];
  $Shipping_area = str_replace("undefined", "", $_POST['Shipping_area']);
  $Shipping_state = str_replace("undefined", "", $_POST['Shipping_state']);
  $Shipping_postal_code = $_POST['postal_code'];
  $House_number = $_POST['house_no'];
  $street = $_POST['street'];
  $password = 'demo123';
  $payment_type = $_POST['payment_type'];
  $amount_received = $_POST['amount_received'];
  $amount_return = $_POST['amount_return'];
  $total_amount = $_POST['total_amount'];
  $order_details = json_decode($_POST['order_details'], true);
  $paymentstatus = $_POST['payment_status'];
  $shipping_cost = $_POST['shipping_cost'];
  $branch_id = $_POST['branch_id'];
  $additional_notes = $_POST['addtional_notes'];
  $tbl_id = $_POST['table_id'];
  $total_netto_tax = $_POST['total_netto_tax'];
  $total_metto_tax = $_POST['total_metto_tax'];
  $order_status = $_POST['order_status'] ?? 'neworder';
  $order_type = $_POST['order_type'];
  $total_discount = $_POST['total_discount'];
  $wallet_balance = $_POST['wallet_balance'];
  $additional_pos_discount = $_POST['additional_pos_discount'];
  $payment_method = $_POST['payment_method'];
  $transaction_id = $_POST['transaction_id'];
  $platform = $_POST['platform'];
  $ordersheduletype = $_POST['ordersheduletype'];
  $sheduletime = $_POST['sheduletime'] . ":00";
  $reservation_id = $_POST['reservation_id'];
  $user_name  = mysqli_real_escape_string($conn, $_POST['user_name'] ?? '');
  $user_email = mysqli_real_escape_string($conn, $_POST['user_email'] ?? '');
  $user_phone = mysqli_real_escape_string($conn, $_POST['user_phone'] ?? '');
  $paymentmethod_charges = $_POST['paymentmethod_charges'];



  date_default_timezone_set('Europe/Berlin');
  $datetime = date('Y-m-d H:i:s', time());

  if ($tbl_id) {
    $sql_order = "INSERT INTO `orders_zee`(`table_id`,`reservation_id`, `status`, `payment_type`, `order_total_price`, `payment_status`, `branch_id`, `total_netto_tax`,`total_metto_tax`, `order_type`, `platform` , `total_discount`, `paymentmethod_charges`) 
                  VALUES ('$tbl_id', '$reservation_id', '$order_status', '$payment_type', '$total_amount', '$paymentstatus', '$branch_id', '$total_netto_tax', '$total_metto_tax', '$order_type', '$platform', '$total_discount', '$paymentmethod_charges')";
    $result_order = mysqli_query($conn, $sql_order);

    if ($result_order) {
      $last_order_id = $conn->insert_id;
      $no_of_deal = 1;
      $addedDepartments = [];
      $department_list = [];

      foreach ($order_details as $details) {
        if ($details['is_deal'] == "yes") {
          $deal_id = $details['deal_id'];
          $deal_qty = $details['deal_qty'];
          $deal_cost = $details['deal_price'];
          $notes = mysqli_real_escape_string($conn, $details['additionalNotes']);
          $no_of_deal++;


          $dealArray = $details['deal_items'];
          $additional_discount = 0;


          if (!empty($additional_pos_discount) && $total_amount > 0) {

            $product_total_price = $deal_cost * $deal_qty;
            foreach ($dealArray as $deal_item) {
              foreach ($deal_item['items_products'] as $product) {
                foreach ($product['addons'] as $addon) {
                  $addon_price = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                  $addon_qty   = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;
                  $product_total_price += ($addon_price * $addon_qty);
                }
                foreach ($product['types'] as $types) {
                        $types_price  = isset($types['price']) ? (float)$types['price'] : 0;
                        $product_total_price += $types_price;
                }
                foreach ($product['dressing'] as $dressing) {
                        $dressing_price  = isset($dressing['price']) ? (float)$dressing['price'] : 0;
                        $product_total_price += $dressing_price;
                }
              }
            }
            // in pos total comes without shipping
            $totalinitial = ($total_amount + $additional_pos_discount);
            $ratio = $product_total_price / $totalinitial;
            $additional_discount = round(($additional_pos_discount * $ratio), 2);
          }


          $additional_discount_inserted = 0;
          foreach ($dealArray as $deal_item) {
            $item_id = $deal_item['item_id'];

            foreach ($deal_item['items_products'] as $product) {
              $product_id = $product['prod_id'];

              $addons = mysqli_real_escape_string($conn, json_encode($product['addons'], JSON_UNESCAPED_UNICODE));
              $types = mysqli_real_escape_string($conn, json_encode($product['types'], JSON_UNESCAPED_UNICODE));
              $dressing = mysqli_real_escape_string($conn, json_encode($product['dressing'], JSON_UNESCAPED_UNICODE));

              $sql_getitems = "SELECT `deal_cost`, `deal_price` FROM `deals` WHERE `deal_id` = $deal_id";
              $execute_get_products = mysqli_query($conn, $sql_getitems);

              if ($execute_get_products) {
                $deal_details = mysqli_fetch_array($execute_get_products);
                $cost = $deal_details['deal_cost'];
                $price = $deal_details['deal_price'];

                $sql_getpro = "SELECT * FROM `products` WHERE `id` = '$product_id'";
                $ex_get_pro = mysqli_query($conn, $sql_getpro);
                $product = mysqli_fetch_array($ex_get_pro);
                $pro_name = $product['name'];
                $pro_decs = $product['description'];
                $pro_discount = $product['discount'];

                if ($additional_discount_inserted === 1) {
                  $additional_discount = 0;
                  $price = 0;
                  $cost = 0;
                }

                $order_details_insert = "INSERT INTO `order_details_zee`(`order_id`, `deal_id`, `deal_item_id`, `product_id`, `product_name`,`product_description`,  `qty`, `cost`, `price`, `addons`, `types`, `dressing`, `no_of_deal`, `additional_notes`, `discount_percent` , `additional_discount`)VALUES ('$last_order_id', '$deal_id', '$item_id', '$product_id', '$pro_name','$pro_decs', '$deal_qty', '$cost', '$price', '$addons', '$types', '$dressing', '$no_of_deal', '$notes', '$pro_discount' , '$additional_discount')";
                $execute_details_insert = mysqli_query($conn, $order_details_insert);
                $additional_discount_inserted = 1;

                // Fetch departments for this product
                $sub_category_id = intval($product['sub_category_id']);
                $sql_department = "SELECT id, department_name FROM departments WHERE JSON_CONTAINS(sub_category_ids, $sub_category_id )";
                $res_dep = mysqli_query($conn, $sql_department);

                if ($res_dep && mysqli_num_rows($res_dep) > 0) {
                  while ($dep = mysqli_fetch_assoc($res_dep)) {

                    // Skip if this department_id already exists
                    if (in_array($dep['id'], $addedDepartments)) {
                      continue;
                    }

                    // Add the record
                    $department_list[] = [
                      "department_id" => $dep['id'],
                      "department_name" => $dep['department_name']
                    ];

                    // Mark as added
                    $addedDepartments[] = $dep['id'];
                  }
                }


                if (!$execute_details_insert) {
                  echo json_encode(["statusCode" => 201, "message" => "Failed to insert deal order details", "error" => mysqli_error($conn)]);
                  exit;
                }
              } else {
                echo json_encode(["statusCode" => 201, "message" => "Failed to fetch product details", "error" => mysqli_error($conn)]);
                exit;
              }
            }
          }
        } else {
          $product_id = $details['id'];
          $product_qty = $details['qty'];

          $product_addons = mysqli_real_escape_string($conn, json_encode($details['addons'], JSON_UNESCAPED_UNICODE));
          $product_types = mysqli_real_escape_string($conn, json_encode($details['types'], JSON_UNESCAPED_UNICODE));
          $product_dressing = mysqli_real_escape_string($conn, json_encode($details['dressing'], JSON_UNESCAPED_UNICODE));

          $get_product_details = "SELECT `id`, `cost`, `price` FROM `products` WHERE `id`= $product_id";
          $execute_get_products = mysqli_query($conn, $get_product_details);

          $notes = mysqli_real_escape_string($conn, $details['additionalNotes']);

          if ($execute_get_products) {
            $product_details = mysqli_fetch_array($execute_get_products);
            $cost = $product_details['cost'];
            $price = $product_details['price'];

            $sql_getpro = "SELECT * FROM `products` WHERE `id` = '$product_id'";
            $ex_get_pro = mysqli_query($conn, $sql_getpro);
            $product = mysqli_fetch_array($ex_get_pro);
            $pro_name = $product['name'];
            $pro_decs = $product['description'];
            $pro_discount = $product['discount'];


            $additional_discount = 0;
            if (!empty($additional_pos_discount) && $total_amount > 0) {

              $product_total_price = $price * $details['qty']  - ($pro_discount / 100 * ($price * $details['qty']));


              foreach ($details['addons'] as $addon) {
                $addon_price = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                $addon_qty   = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;
                $product_total_price += ($addon_price * $addon_qty);
              }
              foreach ($details['types'] as $types) {
                        $types_price  = isset($types['price']) ? (float)$types['price'] : 0;
                        $product_total_price += $types_price;
              }
              foreach ($details['dressing'] as $dressing) {
                        $dressing_price  = isset($dressing['price']) ? (float)$dressing['price'] : 0;
                        $product_total_price += $dressing_price;
              }
              // in pos total is coming wihtout shipping
              $totalinitial = ($total_amount + $additional_pos_discount);
              $ratio = $product_total_price / $totalinitial;

              $additional_discount = round(($additional_pos_discount * $ratio), 2);
            }




            $order_details_insert = "INSERT INTO `order_details_zee`(`order_id`, `product_id`,`product_name`, `product_description` ,`qty`, `cost`, `price`, `addons`, `types`, `dressing`, `additional_notes`, `discount_percent` ,  `additional_discount`) 
                                             VALUES ('$last_order_id', '$product_id', '$pro_name','$pro_decs','$product_qty', '$cost', '$price', '$product_addons', '$product_types', '$product_dressing', '$notes', '$pro_discount' , '$additional_discount')";
            $execute_details_insert = mysqli_query($conn, $order_details_insert);



            // Fetch departments for this product
            $sub_category_id = intval($product['sub_category_id']);
            $sql_department = "SELECT id, department_name FROM departments WHERE JSON_CONTAINS(sub_category_ids, $sub_category_id )";
            $res_dep = mysqli_query($conn, $sql_department);

            if ($res_dep && mysqli_num_rows($res_dep) > 0) {
              while ($dep = mysqli_fetch_assoc($res_dep)) {

                // Skip if this department_id already exists
                if (in_array($dep['id'], $addedDepartments)) {
                  continue;
                }

                // Add the record
                $department_list[] = [
                  "department_id" => $dep['id'],
                  "department_name" => $dep['department_name']
                ];

                // Mark as added
                $addedDepartments[] = $dep['id'];
              }
            }


            if (!$execute_details_insert) {
              echo json_encode(["statusCode" => 201, "message" => "Failed to insert order details", "error" => mysqli_error($conn)]);
              exit;
            }
          } else {
            echo json_encode(["statusCode" => 201, "message" => "Failed to fetch product details", "error" => mysqli_error($conn)]);
            exit;
          }
        }
      }

      // Update table status
      $sql = "UPDATE `tables` SET `status`='available' , `occupied_at` = NULL WHERE `id` = '$tbl_id'";
      $execute = mysqli_query($conn, $sql);

      if ($execute) {
        $started_at = date('Y-m-d H:i:s');
        $uptsql = "UPDATE `tables_details` SET `ended_at`='$started_at' WHERE `tbl_id` = '$tbl_id'";
        $execute = mysqli_query($conn, $uptsql);

        $execute_tbl_order = "UPDATE `tables_order_details` SET `status`= 'complete' WHERE tbl_id='$tbl_id'";
        $ex = mysqli_query($conn, $execute_tbl_order);


        if ($reservation_id) {
          $sql_update_reservation = "UPDATE `reservations` SET `status`='completed' WHERE `id` = '$reservation_id'";
          $execute_update_reservation = mysqli_query($conn, $sql_update_reservation);
        }



        if (!$execute) {
          echo json_encode(["statusCode" => 201, "message" => "Failed to update table details", "error" => mysqli_error($conn)]);
          exit;
        }
      } else {
        echo json_encode(["statusCode" => 201, "message" => "Failed to update table status", "error" => mysqli_error($conn)]);
        exit;
      }

      echo json_encode(["statusCode" => 200, "message" => "Order created successfully", "order_id" => $last_order_id]);



      $sql_tbl = "SELECT * FROM `tables` WHERE `id` = '$tbl_id'";
      $exec_sql_tbl = mysqli_query($conn, $sql_tbl);

      if ($exec_sql_user && mysqli_num_rows($exec_sql_tbl) > 0) {
        $table = mysqli_fetch_array($exec_sql_tbl, MYSQLI_ASSOC);
      }


      $address = $Shipping_address . " " . $Shipping_address_2 . " " . $Shipping_city . " " . $Shipping_area . " " . $Shipping_state . " " . $Shipping_postal_code;

      $order_info = [
        'id' => $last_order_id,
        'order_total_price' => $total_amount,
        'Shipping_Cost' => $shipping_cost,
        'address' => $address,
        'additional_notes' => $additionalNotes,
        'payment_type' => $payment_type,
        'status' => "neworder",
        'created_at' => $datetime,
        'name' => $table['name'],
        "order_type" => $order_type,
        "departments" => $department_list
      ];


      try {
        // configure Pusher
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

        // prepare notification
        $channel = $CHANNEL_1; // Channel name dynamically based on user ID
        $event   = 'new_order';
        $data    = [
          'order_id' => $last_order_id,
          'order_data'  => $order_info,
        ];

        // trigger the event
        $response = $pusher->trigger($channel, $event, $data);

        // if ($response) {
        //     echo "Notification triggered successfully!";
        // } else {
        //     echo "Failed to trigger notification.";
        // }

      } catch (Exception $e) {
        // Handle Pusher error
        error_log("Pusher error: " . $e->getMessage());
        echo "Error triggering notification: " . $e->getMessage();
      }
    } else {
      echo json_encode(["statusCode" => 201, "message" => "Failed to create order", "error" => mysqli_error($conn)]);
    }
  } elseif (!empty($name)) {
    // Check if the user already exists
    $check_user = "SELECT `id`, `phone` FROM `users` WHERE `phone` = '$phone'";
    $result_check_user = mysqli_query($conn, $check_user);


    if (mysqli_num_rows($result_check_user) > 0) {
      echo json_encode(array("statusCode" => 201, "message" => "User already exists"));
    } else {
      // Insert new user
      $sql_insert_user = "INSERT INTO `users`(`role_id`, `name`, `phone`, `email`, `password`, `street`, `postal_code`, `city`, `house_no`) 
                                    VALUES (3, '$name', '$phone', null, '$password', '$street', '$Shipping_postal_code', '$Shipping_city', '$House_number')";
      $result_user = mysqli_query($conn, $sql_insert_user);

      if ($result_user) {
        $last_user_id = $conn->insert_id;

        if ($wallet_balance) {
          $sql_check_wallet = "SELECT `amount` FROM `users` WHERE `id` = '$user_id'";
          $result_check_wallet = mysqli_query($conn, $sql_check_wallet);
          $row_wallet = mysqli_fetch_assoc($result_check_wallet);

          if ($row_wallet && isset($row_wallet['amount'])) {
            $current_balance = $row_wallet['amount'];

            if ($wallet_balance > $current_balance) {
              //   If wallet balance is greater than available amount, show error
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

            $sql_msg = "SELECT `id`, `message_key`, `message_en`, `message_de` FROM `messages` WHERE `message_key` = 'deduct_wallet_balance'";
            $exec_sql_msg = mysqli_query($conn, $sql_msg);
            $data = mysqli_fetch_array($exec_sql_msg);

            $replacements = [
              '{{wallet_balance}}' => $wallet_balance
            ];

            $message_en = str_replace(array_keys($replacements), array_values($replacements), $data['message_en']);
            $message_de = str_replace(array_keys($replacements), array_values($replacements), $data['message_de']);


            $rand_id  = rand(000000, 10000000);

            $sql = "INSERT INTO `tbl_transaction` (`user_id`, `transaction_id`, `amount`, `type`, `message`, `english_message`) VALUES ('$user_id', '$rand_id', '$wallet_balance', 'debit', '$message_de', '$message_en')";

            $ex_sql = mysqli_query($conn, $sql);
          } else {
            // If amount column is not found
            $response = ["status" => false, "Response_code" => 400, "Message" => "Wallet balance not found"];
            echo json_encode($response);
            exit;
          }
        }
        if ($platform === 'website') {
          $street =  $_POST['Shipping_address_2'];
          $House_number = $_POST['city'];
          $name =  $_POST['Shipping_area'];
        }
        // Insert order details
        $sql_order = "INSERT INTO `orders_zee`(`user_id`, `status`, `payment_type`, `order_total_price`, `payment_status`, `Shipping_address`, `Shipping_address_2`, 
                            `Shipping_city`, `Shipping_postal_code`, `Shipping_Cost`, `branch_id`, `addtional_notes`, `total_netto_tax`, `total_metto_tax`,`order_type`, `total_discount`,`payment_method`, `transaction_id`, `platform`, `ordersheduletype`, `sheduletime`, `created_at`, `paymentmethod_charges`) 
                          VALUES ($last_user_id, '$order_status', '$payment_type', '$total_amount', '$paymentstatus', '$street', '$House_number', 
                            '$name', '$Shipping_postal_code', '$shipping_cost', '$branch_id', '$additional_notes', '$total_netto_tax','$total_metto_tax','$order_type','$total_discount', '$payment_method', '$transaction_id', '$platform','$ordersheduletype', '$sheduletime', '$datetime', '$paymentmethod_charges')";



        $result_order = mysqli_query($conn, $sql_order);

        if ($result_order) {

          $last_order_id = $conn->insert_id;
          $no_of_deal = 1;
          $department_list = [];
          $addedDepartments = []; // track added department IDs
          $clean_order_details = [];
          $total_products_price = 0;

          foreach ($order_details as $details) {
            $total_products_price += ($details['price'] * $details['qty']);

            foreach ($details['deal_items'] as $item) {

              foreach ($item['items_products'] as $i) {

                if (!empty($i['addons'])) {

                  foreach ($i['addons'] as $addon) {

                    $addon_price = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                    $addon_qty   = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;

                    $total_products_price += ($addon_price * $addon_qty * $details['qty']);
                  }
                }
              }
            }
          }

          foreach ($order_details as $details) {
            if ($details['is_deal'] == "yes") {
              $deal_id  = $details['deal_id'];
              $deal_qty = $details['deal_qty'];
              $deal_cost = $details['deal_cost'];
              $notes    = mysqli_real_escape_string($conn, $details['additionalNotes']);
              $no_of_deal++;

              $dealArray = $details['deal_items'];
              $additional_discount = 0;

              // --- Discount Calculations (Unchanged) ---
              if (!empty($wallet_balance) && $total_amount > 0) {
                $product_total_price = $deal_cost * $deal_qty;
                foreach ($dealArray as $deal_item) {
                  foreach ($deal_item['items_products'] as $product) {
                    foreach ($product['addons'] as $addon) {
                      $addon_price  = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                      $addon_qty    = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;
                      $isFreeInDeal = isset($addon['isFreeInDeal']) ? (int)$addon['isFreeInDeal'] : 0;
                      $freeQTY      = $isFreeInDeal == 1 ? (isset($addon['freeQTY']) ? (int)$addon['freeQTY'] : 0) : 0;
                      $product_total_price += ($addon_price * ($addon_qty - $freeQTY));
                    }
                    foreach ($product['types'] as $types) {
                        $types_price  = isset($types['price']) ? (float)$types['price'] : 0;
                        $product_total_price += $types_price;
                    }
                    foreach ($product['dressing'] as $dressing) {
                            $dressing_price  = isset($dressing['price']) ? (float)$dressing['price'] : 0;
                            $product_total_price += $dressing_price;
                    }
                  }
                }
                $totalinitial = ($total_amount + $wallet_balance) - $shipping_cost;
                $ratio = $product_total_price / $totalinitial;
                $additional_discount = round(($wallet_balance * $ratio), 2);
              } else if (!empty($additional_pos_discount) && $total_amount > 0) {
                $product_total_price = $deal_cost * $deal_qty;
                foreach ($dealArray as $deal_item) {
                  foreach ($deal_item['items_products'] as $product) {
                    foreach ($product['addons'] as $addon) {
                      $addon_price = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                      $addon_qty   = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;
                      $freeQTY     = isset($addon['freeQTY']) ? (int)$addon['freeQTY'] : 0;
                      $product_total_price += ($addon_price * ($addon_qty - $freeQTY));
                    }
                    foreach ($product['types'] as $types) {
                        $types_price  = isset($types['price']) ? (float)$types['price'] : 0;
                        $product_total_price += $types_price;
                    }
                    foreach ($product['dressing'] as $dressing) {
                            $dressing_price  = isset($dressing['price']) ? (float)$dressing['price'] : 0;
                            $product_total_price += $dressing_price;
                    }
                  }
                }
                // in pos total comes without shipping
                $totalinitial = ($total_amount + $additional_pos_discount);
                $ratio = $product_total_price / $totalinitial;
                $additional_discount = round(($additional_pos_discount * $ratio), 2);
              }

              $additional_discount_inserted = 0;
              $primary_ext_dept_id = null; 

              foreach ($dealArray as &$deal_item) {
                $item_id = $deal_item['item_id'];
                foreach ($deal_item['items_products'] as &$product) {
                  $product_id = $product['prod_id'];
                  $addons   = mysqli_real_escape_string($conn, json_encode($product['addons'], JSON_UNESCAPED_UNICODE));
                  $types    = mysqli_real_escape_string($conn, json_encode($product['types'], JSON_UNESCAPED_UNICODE));
                  $dressing = mysqli_real_escape_string($conn, json_encode($product['dressing'], JSON_UNESCAPED_UNICODE));
                  $is_free  = $product['is_free'];

                  // 1. Fetch Deal Price & Cost
                  $sql_getitems = "SELECT `deal_cost`, `deal_price` FROM `deals` WHERE `deal_id` = $deal_id";
                  $execute_get_products = mysqli_query($conn, $sql_getitems);

                  if ($execute_get_products) {
                    $product_details = mysqli_fetch_array($execute_get_products);
                    $cost  = $product_details['deal_cost'];
                    $price = $product_details['deal_price'];

                    if ($additional_discount_inserted === 1) {
                      $additional_discount = 0;
                      $price = 0;
                      $cost  = 0;
                    }

                    // 2. Fetch Product Details
                    $sql_getpro = "SELECT * FROM `products` WHERE `id` = '$product_id'";
                    $ex_get_pro = mysqli_query($conn, $sql_getpro);
                    $products   = mysqli_fetch_array($ex_get_pro);

                    $pro_name     = $products['name'] ?? '';
                    $pro_decs     = $products['description'] ?? '';
                    $pro_discount = 0;
                    $additional_discount_inserted = 1;

                    // 3. Child DB Insert
                    $order_details_insert = "INSERT INTO `order_details_zee`(`order_id`, `deal_id`, `deal_item_id`, `product_id`, `product_name`,`product_description`, `qty`, `cost`, `price`, `addons`, `types`, `dressing`, `no_of_deal`, `additional_notes`, `discount_percent`, `additional_discount`,`is_free`) 
                                         VALUES ('$last_order_id', '$deal_id', '$item_id', '$product_id','$pro_name','$pro_decs', '$deal_qty', '$cost', '$price', '$addons', '$types', '$dressing', '$no_of_deal', '$notes', '$pro_discount', '$additional_discount', '$is_free')";
                    $execute_details_insert = mysqli_query($conn, $order_details_insert);

                    deductStock($conn, $product_id, $deal_qty, $last_order_id);

                    // 4. Fetch Department Details
                    $current_ext_dept_id = null;
                    $sub_cat_id = intval($products['sub_category_id'] ?? 0);
                    $sql_department = "SELECT id, department_name, external_department_id 
                                   FROM departments 
                                   WHERE status = 'active' 
                                     AND sub_category_ids REGEXP '(^|[^0-9])" . $sub_cat_id . "([^0-9]|$)';";
                    $res_dep = mysqli_query($conn, $sql_department);

                    if ($res_dep && mysqli_num_rows($res_dep) > 0) {
                      while ($dep = mysqli_fetch_assoc($res_dep)) {
                        if (!$current_ext_dept_id) {
                          $current_ext_dept_id = $dep['external_department_id'];
                          if (!$primary_ext_dept_id) {
                            $primary_ext_dept_id = $current_ext_dept_id;
                          }
                        }

                        if (!in_array($dep['id'], $addedDepartments)) {
                          $department_list[] = [
                            "department_id"          => $dep['id'],
                            "department_name"        => $dep['department_name'],
                            "external_department_id" => $dep['external_department_id']
                          ];
                          $addedDepartments[] = $dep['id'];
                        }
                      }
                    }

                    // 5. Fetch Recipe Details
                    $sql_getrecipe = "SELECT `id`, `external_recipe_id` FROM `recipes` WHERE `product_id` = '$product_id'";
                    $exec_sql_getrecipe = mysqli_query($conn, $sql_getrecipe);
                    $recipe = mysqli_fetch_array($exec_sql_getrecipe);

                    // 6. ENRICH PRODUCT IN DEAL ARRAY FOR PARENT API
                    $product['product_name']        = $pro_name;
                    $product['product_description'] = $pro_decs;
                    $product['external_recipe_id']  = $recipe['external_recipe_id'] ?? null;
                    $product['department_id']       = $current_ext_dept_id;
                    $product['sub_category_id']    = $products['sub_category_id'] ?? null;
                    $product['price']               = $price;
                    $product['cost']                = $cost;
                    $product['additional_discount'] = $additional_discount;

                    if (!$execute_details_insert) {
                      echo json_encode(array("statusCode" => 201, "message" => "Failed to insert deal order details", "error" => mysqli_error($conn)));
                      exit;
                    }
                  } else {
                    echo json_encode(array("statusCode" => 201, "message" => "Failed to fetch product details", "error" => mysqli_error($conn)));
                    exit;
                  }
                }
              }
              unset($deal_item, $product); // References break karein

              // 7. PARENT API PAYLOAD BUILD (Outer level par aik martaba)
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
                  "name"            => $details['name'] ?? 'Deal',
                  "description"     => $details['description'] ?? '',
                  "price"           => $details['deal_price'] ?? $details['price'] ?? 0,
                  "cost"            => $details['deal_cost'] ?? $details['cost'] ?? 0,
                  "quantity"        => $deal_qty ?? 1,
                  "is_deal"         => "yes",
                  "deal_id"         => $deal_id,
                  "deal_items"      => $dealArray, // Now enriched with product_name, recipe_id & department_id!
                  "additionalNotes" => $notes,
                  "is_free"         => 0,
                  "addons"          => $details['addons'] ?? [],
                  "types"           => $details['types'] ?? [],
                  "dressing"        => $details['dressing'] ?? [],
                ];
              }
            } else {
              $product_id = $details['id'];
              $product_qty = $details['qty'];



              $product_addons = mysqli_real_escape_string($conn, json_encode($details['addons'], JSON_UNESCAPED_UNICODE));
              $product_types = mysqli_real_escape_string($conn, json_encode($details['types'], JSON_UNESCAPED_UNICODE));
              $product_dressing = mysqli_real_escape_string($conn, json_encode($details['dressing'], JSON_UNESCAPED_UNICODE));
              $notes = mysqli_real_escape_string($conn, $details['additionalNotes']);
              $is_free = $details['is_free'];

              $get_product_details = "SELECT `id`, `cost`, `price` FROM `products` WHERE `id`= $product_id";
              $execute_get_products = mysqli_query($conn, $get_product_details);

              if ($execute_get_products) {
                $product_details = mysqli_fetch_array($execute_get_products);
                $cost = $product_details['cost'];
                $price = $product_details['price'];

                $sql_getpro = "SELECT * FROM `products` WHERE `id` = '$product_id'";
                $ex_get_pro = mysqli_query($conn, $sql_getpro);
                $product = mysqli_fetch_array($ex_get_pro);
                $pro_name = $product['name'];
                $pro_decs = $product['description'];
                $pro_discount = $product['discount'];


                $additional_discount = 0;

                if ($wallet_balance > 0 && $total_products_price > 0) {

                  $product_total_price = $price * $details['qty'];
                  $ratio = $product_total_price / $total_products_price;
                  $additional_discount = round($wallet_balance * $ratio, 2);
                } else if ($additional_pos_discount > 0 && $total_products_price > 0) {
                  $product_total_price = $price * $details['qty'];
                  $ratio = $product_total_price / $total_products_price;
                  $additional_discount = round(($additional_pos_discount * $ratio) / $lengthOfDeal, 2);
                }


                $order_details_insert = "INSERT INTO `order_details_zee`(`order_id`, `product_id`,`product_name`,`product_description`, `qty`, `cost`, `price`, `addons`, `types`, `dressing`, `additional_notes`, `discount_percent`,`additional_discount`,`is_free`) 
                                                     VALUES ('$last_order_id', '$product_id', '$pro_name','$pro_decs', '$product_qty', '$cost', '$price', '$product_addons', '$product_types', '$product_dressing', '$notes', '$pro_discount', '$additional_discount', '$is_free')";
                $execute_details_insert = mysqli_query($conn, $order_details_insert);

                deductStock($conn, $product_id, $product_qty, $last_order_id);

                // Fetch departments for this product
                $sql_department = "SELECT id, department_name, external_department_id 
                   FROM departments 
                   WHERE status = 'active' 
                     AND sub_category_ids REGEXP '(^|[^0-9])" . intval($product['sub_category_id']) . "([^0-9]|$)';";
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

                if (!empty($base_url) && !empty($access_token)) {
                  $sql_getrecipe = "SELECT `id`, `external_recipe_id` FROM `recipes` WHERE `product_id` = '$product_id'";
                  $exec_sql_getrecipe = mysqli_query($conn, $sql_getrecipe);
                  $recipe = mysqli_fetch_array($exec_sql_getrecipe);

                  $clean_order_details[] = [
                    "id"              => $product_id,
                    "recipe_id"       => $recipe['external_recipe_id'] ?? null,
                    "department_id"   => $current_ext_dept_id ?? null,
                    "sub_category_id" => $product['sub_category_id'] ?? null,
                    "name"            => $pro_name ?? '',
                    "description"     => $pro_decs ?? '',
                    "price"           => $price,
                    "cost"            => $cost,
                    "quantity"        => $product_qty,
                    "is_deal"         => $details['is_deal'] ?? "no",
                    "deal_id"         => $details['deal_id'] ?? null,
                    "deal_items"      => $details['deal_items'] ?? [],
                    "additionalNotes" => $details['additionalNotes'] ?? '',
                    "is_free"         => $is_free,
                    "addons"          => $details['addons'] ?? [],
                    "types"           => $details['types'] ?? [],
                    "dressing"        => $details['dressing'] ?? [],
                  ];
                }



                if (!$execute_details_insert) {
                  echo json_encode(array("statusCode" => 201, "message" => "Failed to insert order details", "error" => mysqli_error($conn)));
                  exit;
                }
              } else {
                echo json_encode(array("statusCode" => 201, "message" => "Failed to fetch product details", "error" => mysqli_error($conn)));
                exit;
              }
            }
          }



          //   echo json_encode(array("statusCode" => 200, "message" => "Order created successfully", "order_id" => $last_order_id));
          // External Payload Send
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
              'user_name'            => $user_data['name'] ?? $user_name,
              'user_email'           => $user_data['email'] ?? $user_email,
              'user_phone'           => $user_data['phone'] ?? $user_phone,
              'Shipping_address_2'   => $Shipping_address_2,
              'Shipping_city'        => $Shipping_city,
              'Shipping_area'        => $Shipping_area,
              'Shipping_postal_code' => $Shipping_postal_code,
              'Shipping_cost'        => $shipping_cost,
              'payment_method'       => $payment_method,
              'order_type'           => $order_type,
              'payment_status'       => $paymentstatus,
              'payment_type'         => $payment_type,
              'addtional_notes'      => $additional_notes,
              'order_datails'        => json_encode($clean_order_details, JSON_UNESCAPED_UNICODE),
              'total_netto_tax'      => $total_netto_tax,
              'total_metto_tax'      => $total_metto_tax,
              'branch_id'            => $branch_id,
              'order_total_price'    => $total_amount,
              'total_discount'       => $total_discount,
              'platform'             => $platform,
              'child_order_id'       => $last_order_id
            ];
            sendToPlaceOrderG($external_payload, $base_url);
          }


          $sql_msg = "SELECT `id`, `message_key`, `message_en`, `message_de` FROM `messages` WHERE `message_key` = 'order_success'";
          $exec_sql_msg = mysqli_query($conn, $sql_msg);
          $data = mysqli_fetch_array($exec_sql_msg);

          // Replace placeholders like {{id}} with actual values
          $replacements = [
            '{{order_id}}' => $last_order_id
          ];

          $message_en = str_replace(array_keys($replacements), array_values($replacements), $data['message_en']);
          $message_de = str_replace(array_keys($replacements), array_values($replacements), $data['message_de']);

          echo json_encode(["statusCode" => 200, "message_en" => $message_en, "message_de" => $message_de, "order_id" => $last_order_id]);




          $sql_user = "SELECT * FROM `users` WHERE `id` = '$user_id'";
          $exec_sql_user = mysqli_query($conn, $sql_user);

          if ($exec_sql_user && mysqli_num_rows($exec_sql_user) > 0) {
            $user = mysqli_fetch_array($exec_sql_user, MYSQLI_ASSOC);
          }


          // Insert into notifications table
          $insert_noti_details = "INSERT INTO `notification`( `user_id`, `content`, `purpose`) VALUES ('$user_id','Ihre Bestellung wurde erfolgreich aufgegeben','order')";
          mysqli_query($conn, $insert_noti_details);

          // Fetch user notification token
          $sqltaskMembers = "SELECT orders.id , users.name, users.notification_token FROM `orders_zee` AS orders INNER JOIN users AS users On users.id = orders.user_id WHERE orders.id = $last_order_id";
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
            "en" => 'Ihre Bestellnummer: ' . $last_order_id . ' im Wert von ' . ($total_amount + $shipping_cost) . '€ wurde erfolgreich aufgegeben und wird in den nächsten 45 bis 60 Minuten geliefert.'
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


          $address = $Shipping_address . " " . $Shipping_address_2 . " " . $Shipping_city . " " . $Shipping_area . " " . $Shipping_state . " " . $Shipping_postal_code;

          $order_info = [
            'id' => $last_order_id,
            'order_total_price' => $total_amount,
            'Shipping_Cost' => $shipping_cost,
            'address' => $address,
            'additional_notes' => $additionalNotes,
            'payment_type' => $payment_type,
            'status' => "neworder",
            'created_at' => $datetime,
            'name' => $user['name'],
            "order_type" => $order_type,
            "departments" => $department_list,
          ];


          try {
            // configure Pusher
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

            // prepare notification
            $channel = $CHANNEL_1; // Channel name dynamically based on user ID
            $event   = 'new_order';
            $data    = [
              'order_id' => $last_order_id,
              'order_data'  => $order_info,
            ];

            // trigger the event
            $response = $pusher->trigger($channel, $event, $data);

            // if ($response) {
            //     echo "Notification triggered successfully!";
            // } else {
            //     echo "Failed to trigger notification.";
            // }

          } catch (Exception $e) {
            // Handle Pusher error
            error_log("Pusher error: " . $e->getMessage());
            echo "Error triggering notification: " . $e->getMessage();
          }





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
            $mail->Subject = "New Order #{$last_order_id} – " . htmlspecialchars($APP_NAME);
            $user_name = $user['name'];
            $mail->Body = newOrderEmailTemplate($APP_NAME, $BASE_URL, $last_order_id, $user_name, $address, $total_amount, $shipping_cost, $payment_type, $additionalNotes, $datetime, $LANG);
            $mail->send();
          } catch (Exception $e) {
            // $data = [
            //   "status" => false,
            //   "Response_code" => 500,
            //   "Message" => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"
            // ];
            // echo json_encode($data);
          }
        } else {
          echo json_encode(array("statusCode" => 201, "message" => "Failed to create order", "error" => mysqli_error($conn)));
        }
      } else {
        echo json_encode(array("statusCode" => 201, "message" => "Failed to create user", "error" => mysqli_error($conn)));
      }
    }
  } else {
        if ($payment_type == 'online') {
            $sql_check = "SELECT `id` FROM `orders_zee` WHERE `transaction_id` = '$transaction_id' AND `transaction_id` != ''";
            $r_check = mysqli_query($conn,$sql_check);
        
            if ($r_check && mysqli_num_rows($r_check) > 0) {
                
                $response = ["status" => false,"message" => "Duplicate transaction ID. This payment has already been processed."];
                echo json_encode($response);
                exit;
            }
        }

    if ($user_id) {

      $sql_user = "SELECT * FROM `users` WHERE `id` = '$user_id'";
      $exec_sql_user = mysqli_query($conn, $sql_user);

      if ($exec_sql_user && mysqli_num_rows($exec_sql_user) > 0) {
        $user = mysqli_fetch_array($exec_sql_user, MYSQLI_ASSOC);
      }
    }

    if ($platform === 'website') {
      $street =  $_POST['Shipping_address_2'];
      $House_number = $_POST['city'];
      $name =  $_POST['Shipping_area'];
      if ($user_id) {

        $sql_user = "SELECT * FROM `users` WHERE `id` = '$user_id'";
        $exec_sql_user = mysqli_query($conn, $sql_user);

        if ($exec_sql_user && mysqli_num_rows($exec_sql_user) > 0) {
          $user = mysqli_fetch_array($exec_sql_user, MYSQLI_ASSOC);
        }
      }
    } else if ($platform === 'pos') {
      $street =  $_POST['street'];
      $House_number = $_POST['house_no'];
      $name = $user['name'];
    }


    if ($wallet_balance) {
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

        $sql_msg = "SELECT `id`, `message_key`, `message_en`, `message_de` FROM `messages` WHERE `message_key` = 'deduct_wallet_balance'";
        $exec_sql_msg = mysqli_query($conn, $sql_msg);
        $data = mysqli_fetch_array($exec_sql_msg);

        $replacements = [
          '{{wallet_balance}}' => $wallet_balance
        ];

        $message_en = str_replace(array_keys($replacements), array_values($replacements), $data['message_en']);
        $message_de = str_replace(array_keys($replacements), array_values($replacements), $data['message_de']);

        $rand_id  = rand(000000, 10000000);

        $sql = "INSERT INTO `tbl_transaction` (`user_id`, `transaction_id`, `amount`, `type`, `message`, `english_message`) 
                VALUES ('$user_id', '$rand_id', '$wallet_balance', 'debit', '$message_de', '$message_en')";

        $ex_sql = mysqli_query($conn, $sql);



        // curl_close($ch);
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

    if ($user_id) {

      $sql_update_user = "UPDATE `users` SET `street` = '$street', `postal_code` = '$Shipping_postal_code', `city` = '$Shipping_city', `house_no` = '$House_number' WHERE `id` = $user_id";
      $result_user = mysqli_query($conn, $sql_update_user);

      if (!$result_user) {
        echo json_encode(array("statusCode" => 201, "message" => "Failed to update user", "error" => mysqli_error($conn)));
      }
    }


    $sql = "INSERT INTO `orders_zee`(`user_id`, `status`, `payment_type`, `order_total_price`, 
                    `payment_status`, `Shipping_address`, `Shipping_address_2`, 
                    `Shipping_city`, `Shipping_postal_code`, `Shipping_Cost`,`branch_id`, `addtional_notes`, `total_netto_tax`, `total_metto_tax`, `order_type`, `total_discount`, `payment_method`, `transaction_id`, `platform`, `ordersheduletype`, `sheduletime`, `created_at`,`user_name`, `user_email`, `user_phone`, `paymentmethod_charges`) 
            VALUES ($user_id, '$order_status', '$payment_type', '$total_amount', 
                    '$paymentstatus', '$street', '$House_number', 
                    '$name', '$Shipping_postal_code', '$shipping_cost', '$branch_id', '$additional_notes', '$total_netto_tax', '$total_metto_tax', '$order_type', '$total_discount', '$payment_method', '$transaction_id', '$platform','$ordersheduletype', '$sheduletime', '$datetime', '$user_name', '$user_email', '$user_phone','$paymentmethod_charges')";

    $result = mysqli_query($conn, $sql);

    if ($result) {
      $last_order_id = $conn->insert_id;

      $no_of_deal = 1;
      $department_list = [];
      $addedDepartments = []; // track added department IDs
      $clean_order_details = [];

      foreach ($order_details as $details) {
        if ($details['is_deal'] == "yes") {
          $deal_id  = $details['deal_id'];
          $deal_qty = $details['deal_qty'];
          $deal_cost = $details['deal_price'];
          $notes    = mysqli_real_escape_string($conn, $details['additionalNotes']);
          $no_of_deal++;

          $dealArray = $details['deal_items'];
          $additional_discount = 0;

          // --- Discount Calculations (Unchanged) ---
          if (!empty($wallet_balance) && $total_amount > 0) {
            $product_total_price = $deal_cost * $deal_qty;
            foreach ($dealArray as $deal_item) {
              foreach ($deal_item['items_products'] as $product) {
                foreach ($product['addons'] as $addon) {
                  $addon_price  = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                  $addon_qty    = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;
                  $isFreeInDeal = isset($addon['isFreeInDeal']) ? (int)$addon['isFreeInDeal'] : 0;
                  $freeQTY      = $isFreeInDeal == 1 ? (isset($addon['freeQTY']) ? (int)$addon['freeQTY'] : 0) : 0;
                  $product_total_price += ($addon_price * ($addon_qty - $freeQTY));
                }
                foreach ($product['types'] as $types) {
                        $types_price  = isset($types['price']) ? (float)$types['price'] : 0;
                        $product_total_price += $types_price;
                }
                foreach ($product['dressing'] as $dressing) {
                        $dressing_price  = isset($dressing['price']) ? (float)$dressing['price'] : 0;
                        $product_total_price += $dressing_price;
                }
              }
            }
            // in Web total is coming with shipping
            $totalinitial = ($total_amount + $wallet_balance) - $shipping_cost;
            $ratio = $product_total_price / $totalinitial;
            $additional_discount = round(($wallet_balance * $ratio), 2);
          } else if (!empty($additional_pos_discount) && $total_amount > 0) {
            $product_total_price = $deal_cost * $deal_qty;
            foreach ($dealArray as $deal_item) {
              foreach ($deal_item['items_products'] as $product) {
                foreach ($product['addons'] as $addon) {
                  $addon_price = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                  $addon_qty   = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;
                  $freeQTY     = isset($addon['freeQTY']) ? (int)$addon['freeQTY'] : 0;
                  $product_total_price += ($addon_price * ($addon_qty - $freeQTY));
                }
                foreach ($product['types'] as $types) {
                        $types_price  = isset($types['price']) ? (float)$types['price'] : 0;
                        $product_total_price += $types_price;
                }
                foreach ($product['dressing'] as $dressing) {
                        $dressing_price  = isset($dressing['price']) ? (float)$dressing['price'] : 0;
                        $product_total_price += $dressing_price;
                }
              }
            }
            // in PO total is coming without shipping
            $totalinitial = ($total_amount + $additional_pos_discount);
            $ratio = $product_total_price / $totalinitial;
            $additional_discount = round(($additional_pos_discount * $ratio), 2);
          }

          $additional_discount_inserted = 0;
          $primary_ext_dept_id = null; // Deal ke level par department tracking

          // PASS BY REFERENCE (&$deal_item, &$product) taake $dealArray update ho sakay
          foreach ($dealArray as &$deal_item) {
            $item_id = $deal_item['item_id'];
            foreach ($deal_item['items_products'] as &$product) {
              $product_id = $product['prod_id'];
              $addons   = mysqli_real_escape_string($conn, json_encode($product['addons'], JSON_UNESCAPED_UNICODE));
              $types    = mysqli_real_escape_string($conn, json_encode($product['types'], JSON_UNESCAPED_UNICODE));
              $dressing = mysqli_real_escape_string($conn, json_encode($product['dressing'], JSON_UNESCAPED_UNICODE));
              $is_free  = $product['is_free'];

              // 1. Fetch Deal Price & Cost
              $sql_getitems = "SELECT `deal_cost`, `deal_price` FROM `deals` WHERE `deal_id` = $deal_id";
              $execute_get_products = mysqli_query($conn, $sql_getitems);

              if ($execute_get_products) {
                $product_details = mysqli_fetch_array($execute_get_products);
                $cost  = $product_details['deal_cost'];
                $price = $product_details['deal_price'];

                if ($additional_discount_inserted === 1) {
                  $additional_discount = 0;
                  $price = 0;
                  $cost  = 0;
                }

                // 2. Fetch Product Details
                $sql_getpro = "SELECT * FROM `products` WHERE `id` = '$product_id'";
                $ex_get_pro = mysqli_query($conn, $sql_getpro);
                $products   = mysqli_fetch_array($ex_get_pro);

                $pro_name     = $products['name'] ?? '';
                $pro_decs     = $products['description'] ?? '';
                $pro_discount = 0;
                $additional_discount_inserted = 1;

                // 3. Child DB Insert
                $order_details_insert = "INSERT INTO `order_details_zee`(`order_id`, `deal_id`, `deal_item_id`, `product_id`, `product_name`,`product_description`, `qty`, `cost`, `price`, `addons`, `types`, `dressing`, `no_of_deal`, `additional_notes`, `discount_percent`, `additional_discount`,`is_free`) 
                                         VALUES ('$last_order_id', '$deal_id', '$item_id', '$product_id','$pro_name','$pro_decs', '$deal_qty', '$cost', '$price', '$addons', '$types', '$dressing', '$no_of_deal', '$notes', '$pro_discount', '$additional_discount', '$is_free')";
                $execute_details_insert = mysqli_query($conn, $order_details_insert);

                deductStock($conn, $product_id, $deal_qty, $last_order_id);

                // 4. Fetch Department Details
                $current_ext_dept_id = null;
                $sub_cat_id = intval($products['sub_category_id'] ?? 0);
                $sql_department = "SELECT id, department_name, external_department_id 
                                   FROM departments 
                                   WHERE status = 'active' 
                                     AND sub_category_ids REGEXP '(^|[^0-9])" . $sub_cat_id . "([^0-9]|$)';";
                $res_dep = mysqli_query($conn, $sql_department);

                if ($res_dep && mysqli_num_rows($res_dep) > 0) {
                  while ($dep = mysqli_fetch_assoc($res_dep)) {
                    if (!$current_ext_dept_id) {
                      $current_ext_dept_id = $dep['external_department_id'];
                      if (!$primary_ext_dept_id) {
                        $primary_ext_dept_id = $current_ext_dept_id;
                      }
                    }

                    if (!in_array($dep['id'], $addedDepartments)) {
                      $department_list[] = [
                        "department_id"          => $dep['id'],
                        "department_name"        => $dep['department_name'],
                        "external_department_id" => $dep['external_department_id']
                      ];
                      $addedDepartments[] = $dep['id'];
                    }
                  }
                }

                // 5. Fetch Recipe Details
                $sql_getrecipe = "SELECT `id`, `external_recipe_id` FROM `recipes` WHERE `product_id` = '$product_id'";
                $exec_sql_getrecipe = mysqli_query($conn, $sql_getrecipe);
                $recipe = mysqli_fetch_array($exec_sql_getrecipe);

                // 6. ENRICH PRODUCT IN DEAL ARRAY FOR PARENT API
                $product['product_name']        = $pro_name;
                $product['product_description'] = $pro_decs;
                $product['external_recipe_id']  = $recipe['external_recipe_id'] ?? null;
                $product['department_id']       = $current_ext_dept_id;
                $product['sub_category_id']    = $products['sub_category_id'] ?? null;
                $product['price']               = $price;
                $product['cost']                = $cost;
                $product['additional_discount'] = $additional_discount;

                if (!$execute_details_insert) {
                  echo json_encode(array("statusCode" => 201, "message" => "Failed to insert deal order details", "error" => mysqli_error($conn)));
                  exit;
                }
              } else {
                echo json_encode(array("statusCode" => 201, "message" => "Failed to fetch product details", "error" => mysqli_error($conn)));
                exit;
              }
            }
          }
          unset($deal_item, $product); // References break karein

          // 7. PARENT API PAYLOAD BUILD (Outer level par aik martaba)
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
              "name"            => $details['name'] ?? 'Deal',
              "description"     => $details['description'] ?? '',
              "price"           => $details['deal_price'] ?? $details['price'] ?? 0,
              "cost"            => $details['deal_cost'] ?? $details['cost'] ?? 0,
              "quantity"        => $deal_qty ?? 1,
              "is_deal"         => "yes",
              "deal_id"         => $deal_id,
              "deal_items"      => $dealArray, // Now enriched with product_name, recipe_id & department_id!
              "additionalNotes" => $notes,
              "is_free"         => 0,
              "addons"          => $details['addons'] ?? [],
              "types"           => $details['types'] ?? [],
              "dressing"        => $details['dressing'] ?? [],
            ];
          }
        } else {

          $product_id = $details['id'];
          $product_qty = $details['qty'];


          $product_addons = mysqli_real_escape_string($conn, json_encode($details['addons'], JSON_UNESCAPED_UNICODE));
          $product_types = mysqli_real_escape_string($conn, json_encode($details['types'], JSON_UNESCAPED_UNICODE));
          $product_dressing = mysqli_real_escape_string($conn, json_encode($details['dressing'], JSON_UNESCAPED_UNICODE));
          $notes = mysqli_real_escape_string($conn, $details['additionalNotes'] ?? '');
          $is_free = $details['is_free'];

          $get_product_details = "SELECT `id`, `cost`, `price` FROM `products` WHERE `id` = '$product_id'";
          $execute_get_products = mysqli_query($conn, $get_product_details);

          if ($execute_get_products) {
            $product_details = mysqli_fetch_array($execute_get_products);
            $cost = $product_details['cost'];
            $price = $product_details['price'];

            $sql_getpro = "SELECT * FROM `products` WHERE `id` = '$product_id'";
            $ex_get_pro = mysqli_query($conn, $sql_getpro);
            $product = mysqli_fetch_array($ex_get_pro);
            $pro_name = $product['name'];
            $pro_decs = $product['description'];
            $pro_discount = $product['discount'];



            $additional_discount = 0;

            if (!empty($wallet_balance) && $total_amount > 0) {

              $product_total_price = $price * $details['qty']  - ($pro_discount / 100 * ($price * $details['qty']));
            
            
             
               
            

              foreach ($details['addons'] as $addon) {
                  $addon_price = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                  $addon_qty   = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;
                  $freeQTY     = isset($addon['freeQTY']) ? (int)$addon['freeQTY'] : 0;
                  $product_total_price += ($addon_price * ($addon_qty - $freeQTY));
              }
              foreach ($details['types'] as $types) {
                        $types_price  = isset($types['price']) ? (float)$types['price'] : 0;
                        $product_total_price += $types_price;
              }
              foreach ($details['dressing'] as $dressing) {
                        $dressing_price  = isset($dressing['price']) ? (float)$dressing['price'] : 0;
                        $product_total_price += $dressing_price;
              }

              $totalinitial = ($total_amount + $wallet_balance) - $shipping_cost;
              $ratio = $product_total_price / $totalinitial;

              $additional_discount = round(($wallet_balance * $ratio), 2);
            } else if (!empty($additional_pos_discount) && $total_amount > 0) {

              $product_total_price = $price * $details['qty']  - ($pro_discount / 100 * ($price * $details['qty']));


              foreach ($details['addons'] as $addon) {
                  $addon_price = isset($addon['as_price']) ? (float)$addon['as_price'] : 0;
                  $addon_qty   = isset($addon['quantity']) ? (int)$addon['quantity'] : 1;
                  $freeQTY     = isset($addon['freeQTY']) ? (int)$addon['freeQTY'] : 0;
                  $product_total_price += ($addon_price * ($addon_qty - $freeQTY));
              }
              foreach ($details['types'] as $types) {
                        $types_price  = isset($types['price']) ? (float)$types['price'] : 0;
                        $product_total_price += $types_price;
              }
              foreach ($details['dressing'] as $dressing) {
                        $dressing_price  = isset($dressing['price']) ? (float)$dressing['price'] : 0;
                        $product_total_price += $dressing_price;
              }
               // in POS total is coming without shipping
              $totalinitial = ($total_amount + $additional_pos_discount);
              $ratio = $product_total_price / $totalinitial;

              $additional_discount = round(($additional_pos_discount * $ratio), 2);
            }

            $order_details_insert = "INSERT INTO `order_details_zee`(`order_id`, `product_id`,`product_name`,`product_description`, `qty`, `cost`, `price`, `addons`, `types`, `dressing`, `additional_notes`, `discount_percent`, `additional_discount`,`is_free`) 
                                                     VALUES ('$last_order_id', '$product_id', '$pro_name','$pro_decs', '$product_qty', '$cost', '$price', '$product_addons', '$product_types', '$product_dressing', '$notes', '$pro_discount', '$additional_discount', '$is_free')";

            $execute_details_insert = mysqli_query($conn, $order_details_insert);


            deductStock($conn, $product_id, $product_qty, $last_order_id);

            // Fetch departments for this product
            $sql_department = "SELECT id, department_name, external_department_id 
                   FROM departments 
                   WHERE status = 'active' 
                     AND sub_category_ids REGEXP '(^|[^0-9])" . intval($product['sub_category_id']) . "([^0-9]|$)';";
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

            if (!empty($base_url) && !empty($access_token)) {
              $sql_getrecipe = "SELECT `id`, `external_recipe_id` FROM `recipes` WHERE `product_id` = '$product_id'";
              $exec_sql_getrecipe = mysqli_query($conn, $sql_getrecipe);
              $recipe = mysqli_fetch_array($exec_sql_getrecipe);

              $clean_order_details[] = [
                "id"              => $product_id,
                "recipe_id"       => $recipe['external_recipe_id'] ?? null,
                "department_id"   => $current_ext_dept_id ?? null,
                "sub_category_id" => $product['sub_category_id'] ?? null,
                "name"            => $pro_name ?? '',
                "description"     => $pro_decs ??  '',
                "price"           => $price ??  0,
                "cost"            => $cost ??  0,
                "quantity"        => $product_qty ?? 0,
                "is_deal"         => "no",
                "deal_id"         => $deal_id,
                "deal_items"      => $dealArray,
                "additionalNotes" => $notes ?? '',
                "is_free"         => $is_free,
                "addons"          => $details['addons'] ?? [],
                "types"           => $details['types'] ?? [],
                "dressing"        => $details['dressing'] ?? [],
              ];
            }

            if (!$execute_details_insert) {
              echo json_encode(array("statusCode" => 201, "message" => "Failed to insert order details", "error" => mysqli_error($conn)));
              exit;
            }
          } else {
            echo json_encode(array("statusCode" => 201, "message" => "Failed to fetch product details", "error" => mysqli_error($conn)));
            exit;
          }
        }
      }

      //  echo json_encode(array("statusCode" => 200, "message" => "Order created successfully", "order_id" => $last_order_id));
      // External Payload Send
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
          'user_name'            => $user_data['name'] ?? $user_name ?? '',
          'user_email'           => $user_data['email'] ?? $user_email ?? '',
          'user_phone'           => $user_data['phone'] ?? $user_phone ?? '',
          'Shipping_address_2'   => $Shipping_address_2,
          'Shipping_city'        => $Shipping_city,
          'Shipping_area'        => $Shipping_area,
          'Shipping_postal_code' => $Shipping_postal_code,
          'Shipping_cost'        => $shipping_cost,
          'payment_method'       => $payment_method,
          'order_type'           => $order_type,
          'payment_status'       => $paymentstatus,
          'payment_type'         => $payment_type,
          'addtional_notes'      => $additional_notes,
          'order_datails'        => json_encode($clean_order_details, JSON_UNESCAPED_UNICODE),
          'total_netto_tax'      => $total_netto_tax,
          'total_metto_tax'      => $total_metto_tax,
          'branch_id'            => $branch_id,
          'order_total_price'    => $total_amount,
          'total_discount'       => $total_discount,
          'platform'             => $platform,
          'child_order_id'       => $last_order_id
        ];
        sendToPlaceOrderG($external_payload, $base_url);
      }
      $sql_msg = "SELECT `id`, `message_key`, `message_en`, `message_de` FROM `messages` WHERE `message_key` = 'order_success'";
      $exec_sql_msg = mysqli_query($conn, $sql_msg);
      $data = mysqli_fetch_array($exec_sql_msg);

      // Replace placeholders like {{id}} with actual values
      $replacements = [
        '{{order_id}}' => $last_order_id
      ];

      $message_en = str_replace(array_keys($replacements), array_values($replacements), $data['message_en']);
      $message_de = str_replace(array_keys($replacements), array_values($replacements), $data['message_de']);

      echo json_encode(["statusCode" => 200, "message_en" => $message_en, "message_de" => $message_de, "order_id" => $last_order_id]);


      $address = $Shipping_address . " " . $Shipping_address_2 . " " . $Shipping_city . " " . $Shipping_area . " " . $Shipping_state . " " . $Shipping_postal_code;


      $sql_user = "SELECT * FROM `users` WHERE `id` = '$user_id'";
      $exec_sql_user = mysqli_query($conn, $sql_user);

      if ($exec_sql_user && mysqli_num_rows($exec_sql_user) > 0) {
        $user = mysqli_fetch_array($exec_sql_user, MYSQLI_ASSOC);
      }

      // Insert into notifications table
      $insert_noti_details = "INSERT INTO `notification`( `user_id`, `content`, `purpose`) VALUES ('$user_id','Ihre Bestellung wurde erfolgreich aufgegeben','order')";
      mysqli_query($conn, $insert_noti_details);

      // Fetch user notification token
      $sqltaskMembers = "SELECT orders.id , users.name, users.notification_token FROM `orders_zee` AS orders INNER JOIN users AS users On users.id = orders.user_id WHERE orders.id = $last_order_id";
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
        "en" => 'Ihre Bestellnummer: ' . $last_order_id . ' im Wert von ' . ($total_amount + $shipping_cost) . '€ wurde erfolgreich aufgegeben und wird in den nächsten 45 bis 60 Minuten geliefert.'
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



      $order_info = [
        'id' => $last_order_id,
        'order_total_price' => $total_amount,
        'Shipping_Cost' => $shipping_cost,
        'address' => $address,
        'additional_notes' => $additionalNotes,
        'payment_type' => $payment_type,
        'status' => "neworder",
        'created_at' => $datetime,
        'name' => $user['name'] ?? $_POST['user_name'],
        "order_type" => $order_type,
        "departments" => $department_list,
      ];



      try {
        // configure Pusher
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

        // prepare notification
        $channel = $CHANNEL_1; // Channel name 
        $event   = 'new_order';
        $data    = [
          'order_id' => $last_order_id,
          'order_data'  => $order_info,
        ];

        // trigger the event
        $response = $pusher->trigger($channel, $event, $data);

        // if ($response) {
        //     echo "Notification triggered successfully!";
        // } else {
        //     echo "Failed to trigger notification.";
        // }

      } catch (Exception $e) {
        // Handle Pusher error
        // error_log("Pusher error: " . $e->getMessage());
        // echo "Error triggering notification: " . $e->getMessage();
      }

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
        $mail->Subject = "New Order #{$last_order_id} – " . htmlspecialchars($APP_NAME);

        $user_name = $user['name'];
        $mail->Body = newOrderEmailTemplate($APP_NAME, $BASE_URL, $last_order_id, $user_name, $address, $total_amount, $shipping_cost, $payment_type, $additionalNotes, $datetime, $LANG);




        $mail->send();
      } catch (Exception $e) {
        // $data = [
        //   "status" => false,
        //   "Response_code" => 500,
        //   "Message" => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"
        // ];
        // echo json_encode($data);
      }
    } else {
      echo json_encode(array("statusCode" => 201, "message" => "Failed to create order", "error" => mysqli_error($conn)));
    }
  }
} else {

  http_response_code(401);
  echo json_encode(array("statusCode" => 401, "message" => "Method Not Allowed"));
}
mysqli_close($conn);
