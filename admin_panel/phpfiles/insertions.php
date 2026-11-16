<?php
define('BASE_DIRECTORY', __DIR__ . '/../../API/');
require_once __DIR__ . '/../../functions/email_templates.php';
require BASE_DIRECTORY . 'PHPMailer-master/src/PHPMailer.php';
require BASE_DIRECTORY . 'PHPMailer-master/src/SMTP.php';
require BASE_DIRECTORY . 'PHPMailer-master/src/Exception.php';
require_once BASE_DIRECTORY . 'vendor/autoload.php';
use Pusher\Pusher;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// error_reporting(E_ALL);
// ini_set('display_errors', 1);


if(isset($_POST['btn_delete_slider'])){
    include('../connection.php');
    $id = $_POST['slider_id'];
    $sql = "DELETE FROM `sliders` WHERE `id` = '$id'";
    $result = mysqli_query($conn, $sql);
    
    if($result){
        header("Location:../manageSliders.php");
    }else{
        echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manageSliders.php'</script>";
    }

}
function convertToWebp($sourceFile, $destinationPath, $quality = 80)
{
    if (!file_exists($sourceFile)) {
        return false;
    }

    $imageInfo = getimagesize($sourceFile);

    if (!$imageInfo) {
        return false;
    }

    $mime = $imageInfo['mime'];

    switch ($mime) {

        case 'image/jpeg':
            $image = imagecreatefromjpeg($sourceFile);
            break;

        case 'image/png':
            $image = imagecreatefrompng($sourceFile);

            // Preserve transparency
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);

            break;

        case 'image/gif':
            $image = imagecreatefromgif($sourceFile);
            break;

        case 'image/webp':
            $image = imagecreatefromwebp($sourceFile);
            break;

        default:
            return false;
    }

    if (!$image) {
        return false;
    }

    $result = imagewebp($image, $destinationPath, $quality);

    imagedestroy($image);

    return $result;
}


if (isset($_POST['btn_update_recipe'])) {
  include('../connection.php');
    $recipe_id = $_POST['recipe_id'];
    $product_id = $_POST['product_id'];
    $external_recipe_id = $_POST['external_recipe_id'];

    $ingredients = $_POST['ingredients'] ?? [];

    $finalIngredients = [];

    foreach ($ingredients as $raw_id => $data) {

        $qty = $data['qty'] ?? 0;
        $unit = $data['unit'] ?? '';

        if ($qty > 0 && $raw_id > 0) {
            $finalIngredients[] = [
                "raw_product_id" => $raw_id,
                "qty" => $qty,
                "unit" => $unit
            ];
        }
    }

    $jsonIngredients = mysqli_real_escape_string(
        $conn,
        json_encode($finalIngredients, JSON_UNESCAPED_UNICODE)
    );

    $sql = "UPDATE recipes 
            SET product_id = '$product_id',
                ingredients = '$jsonIngredients',
                external_recipe_id = '$external_recipe_id'
            WHERE id = '$recipe_id'";

    $run = mysqli_query($conn, $sql);

    if ($run) {
        header("Location: ../manage_recipe.php?Massage=Recipe Updated Successfully");
        exit;
    } else {
        header("Location: ../manage_recipe.php?Massage=Update Failed");
        exit;
    }
}

if(isset($_POST['btn_delete_recipe'])){
    include('../connection.php');
    $id = $_POST['recipe_id'];
    $sql = "DELETE FROM `recipes` WHERE `id` = '$id'";
    $result = mysqli_query($conn, $sql);
    
    if($result){
        header("Location:../manage_recipe.php?Massage=Sucessfully Deleted");
    }else{
        echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_recipe.php'</script>";
    }

}


if(isset($_POST['btn_insert_recipe'])){
  include('../connection.php');
    $product_id = $_POST['product_id'];
    $ingredients = array_values($_POST['ingredients']);
       $external_recipe_id = $_POST['external_recipe_id'];

    $json = json_encode($ingredients, JSON_UNESCAPED_UNICODE);

    $sql = "INSERT INTO recipes (product_id, ingredients, external_recipe_id) VALUES ('$product_id', '$json', '$external_recipe_id')";
    $result = mysqli_query($conn,$sql );

    if ($result) {
        header("Location:../manage_recipe.php?Massage=Sucessfully Inserted");
      }else {
        echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_recipe.php'</script>";
      }
}


// INSERT PROCESS
if (isset($_POST['btn_insert_pro_timing'])) {
 include('../connection.php');
    $timing_name = mysqli_real_escape_string($conn, $_POST['timing_name']);
    $start_time  = mysqli_real_escape_string($conn, $_POST['start_time']);
    $end_time    = mysqli_real_escape_string($conn, $_POST['end_time']);
    $status      = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Checkboxes array ko comma-separated string mein convert karna
    $days_array  = isset($_POST['days']) ? $_POST['days'] : array();
    $days        = mysqli_real_escape_string($conn, implode(',', $days_array));

    $sql = "INSERT INTO `product_timings` (`timing_name`, `days`, `start_time`, `end_time`, `status`) 
            VALUES ('$timing_name', '$days', '$start_time', '$end_time', '$status')";
    
    $result = mysqli_query($conn, $sql);

    if ($result) {
        header("Location: ../manage_product_timmings.php?Massage=Sucessfully Inserted");
        exit();
    } else {
        echo "<script>alert('Error inserting data: " . mysqli_error($conn) . "');window.location.href='../manage_product_timmings.php';</script>";
    }
}

// UPDATE PROCESS
if (isset($_POST['btn_update_pro_timing'])) {
 include('../connection.php');
    $id          = mysqli_real_escape_string($conn, $_POST['timing_id']);
    $timing_name = mysqli_real_escape_string($conn, $_POST['timing_name']);
    $start_time  = mysqli_real_escape_string($conn, $_POST['start_time']);
    $end_time    = mysqli_real_escape_string($conn, $_POST['end_time']);
    $status      = mysqli_real_escape_string($conn, $_POST['status']);

    // Checkboxes array ko comma-separated string mein convert karna
    $days_array  = isset($_POST['days']) ? $_POST['days'] : array();
    $days        = mysqli_real_escape_string($conn, implode(',', $days_array));

    $sql = "UPDATE `product_timings` 
            SET `timing_name` = '$timing_name',
                `days`        = '$days',
                `start_time`  = '$start_time',
                `end_time`    = '$end_time',
                `status`      = '$status' 
            WHERE `id` = '$id'";
    
    $result = mysqli_query($conn, $sql);

    if ($result) {
        echo "<script>alert('Updated successfully');window.location.href='../manage_product_timmings.php';</script>";
    } else {
        echo "<script>alert('Error updating table: " . mysqli_error($conn) . "');window.location.href='../manage_product_timmings.php';</script>";
    }
}
if(isset($_POST['btn_delete_time'])){
    include('../connection.php');
    $id = $_POST['ti_id'];
    $sql = "DELETE FROM `product_timings` WHERE `id` = '$id'";
    $result = mysqli_query($conn, $sql);
    
    if($result){
        header("Location:../manage_product_timmings.php?Massage=Sucessfully Deleted");
    }else{
        echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_product_timmings.php'</script>";
    }

}




if(isset($_POST['btn_delete_cart'])){
    include('../connection.php');
    $id = $_POST['crt_id'];
    $sql = "DELETE FROM `cart_discounts` WHERE `id` = '$id'";
    $result = mysqli_query($conn, $sql);
    
    if($result){
        header("Location:../manage_cartdiscount.php?Massage=Sucessfully Deleted");
    }else{
        echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_cartdiscount.php'</script>";
    }

}
if (isset($_POST['btn_update_cartdiscount'])) {
//     error_reporting(E_ALL);
// ini_set('display_errors', 1);
    include('../connection.php');

    $id = $_POST['cart_discount_id'];
    $cart_value = $_POST['cart_value'];
    $discount_type = $_POST['discount_type'];
    $no_item = $_POST['no_item'];
    $status = $_POST['status'];
    $message = $_POST['message'];

  
    $product_ids = isset($_POST['product_ids']) 
        ? json_encode($_POST['product_ids']) 
        : json_encode([]);


    // Update SQL
    $sql = "UPDATE `cart_discounts` SET `cart_value`='$cart_value',`discount_type`='$discount_type',`product_ids`='$product_ids',`no_item`='$no_item',`status`='$status', `message` = '$message' WHERE `id` = '$id'";
    
    
   $result = mysqli_query($conn, $sql);
    if ($result) {
     echo "<script>alert('Updated successfully');window.location.href='../manage_cartdiscount.php'</script>";
    } else {
        echo "<script>alert('Error updating table: " . mysqli_error($conn) . "');window.location.href='../manage_cartdiscount.php'</script>";
    }
}
if (isset($_POST['btn_insert_cartdiscount'])) {

  include('../connection.php');
  $cart_value = $_POST['cart_value'];
  $discount_type = $_POST['discount_type'];
  $product_ids = $_POST['product_ids'];
  $no_item = $_POST['no_item'];
  $status = $_POST['status'];
  $message = $_POST['message'];
  
  $encoded_ids = json_encode($product_ids);


    $sql = "INSERT INTO `cart_discounts`( `cart_value`, `discount_type`, `product_ids`, `no_item`, `status`, `message`) VALUES ('$cart_value','$discount_type','$encoded_ids','$no_item','$status', '$message')";
    
      $result = mysqli_query($conn, $sql);
      if ($result) {
          
        header("Location:../manage_cartdiscount.php?Massage=Sucessfully Inserted");
      }else {
        echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_cartdiscount.php'</script>";
      }
}



if(isset($_POST['btn_delete_depart'])){
    include('../connection.php');
    $id = $_POST['dpt_id'];
    $sql = "DELETE FROM `departments` WHERE `id` = '$id'";
    $result = mysqli_query($conn, $sql);
    
    if($result){
        header("Location:../manage_departments.php?Massage=Sucessfully Deleted");
    }else{
        echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_departments.php'</script>";
    }

}
if (isset($_POST['btn_update_depart'])) {
    include('../connection.php');

    $dpt_id = intval($_POST['dpt_id']);
    $department_name = mysqli_real_escape_string($conn, $_POST['department_name']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $external_department_id = mysqli_real_escape_string($conn, $_POST['external_department_id']);

    // --- SAFE SUBCATEGORY HANDLING (INTEGER CASTING) ---
    if (isset($_POST['sub_category_ids']) && is_array($_POST['sub_category_ids'])) {
        $subcategory_ids = array_map('intval', $_POST['sub_category_ids']);
    } else {
        $subcategory_ids = [];
    }

    $encoded_ids = json_encode($subcategory_ids);

    // Update Query
    $sql = "UPDATE `departments` 
            SET `department_name` = '$department_name',
                `sub_category_ids` = '$encoded_ids',
                `status` = '$status', 
                `external_department_id` = '$external_department_id' 
            WHERE `id` = $dpt_id";

    $result = mysqli_query($conn, $sql);
    if ($result) {
        echo "<script>alert('Updated successfully');window.location.href='../manage_departments.php';</script>";
    } else {
        echo "<script>alert('Error updating table: " . mysqli_error($conn) . "');window.location.href='../manage_departments.php';</script>";
    }
}

if (isset($_POST['btn_insert_depart'])) {
    include('../connection.php');

    $department_name = mysqli_real_escape_string($conn, $_POST['department_name']);
    $external_department_id = mysqli_real_escape_string($conn, $_POST['external_department_id']);

    // --- SAFE SUBCATEGORY HANDLING (INTEGER CASTING) ---
    if (isset($_POST['sub_category_ids']) && is_array($_POST['sub_category_ids'])) {
        $subcategory_ids = array_map('intval', $_POST['sub_category_ids']);
    } else {
        $subcategory_ids = [];
    }

    $encoded_ids = json_encode($subcategory_ids);

    // Insert Query
    $sql = "INSERT INTO `departments` (`department_name`, `sub_category_ids`, `status`, `external_department_id`, `created_at`) 
            VALUES ('$department_name', '$encoded_ids', 'active', '$external_department_id', NOW())";

    $result = mysqli_query($conn, $sql);
    if ($result) {
        header("Location: ../manage_departments.php?Massage=Sucessfully Inserted");
        exit();
    } else {
        echo "<script>alert('Error inserting department: " . mysqli_error($conn) . "');window.location.href='../manage_departments.php';</script>";
    }
}


if (isset($_POST['btn_delete_holiday'])) {
    include('../connection.php'); // Include DB connection

    $id = intval($_POST['id']);
    $query = "DELETE FROM holiday_timings WHERE id = $id";

    if (mysqli_query($conn, $query)) {
        echo json_encode(['status' => true]);
    } else {
        echo json_encode(['status' => false, 'message' => 'Query failed']);
    }
}


if (isset($_POST['btnSubmitHolidays'])) {
    
    include('../connection.php');
    foreach ($_POST['holiday_dates'] as $holiday) {
        $date = mysqli_real_escape_string($conn, $holiday['date']);
        $start1 = mysqli_real_escape_string($conn, $holiday['start1']);
        $end1   = mysqli_real_escape_string($conn, $holiday['end1']);
        $start2 = mysqli_real_escape_string($conn, $holiday['start2']);
        $end2   = mysqli_real_escape_string($conn, $holiday['end2']);

        // Optional: check if already exists
        $check = mysqli_query($conn, "SELECT * FROM holiday_timings WHERE date = '$date'");
        if (mysqli_num_rows($check) > 0) {
            // update
            $query = "UPDATE holiday_timings SET start_time_1='$start1', end_time_1='$end1', start_time_2='$start2', end_time_2='$end2' WHERE date='$date'";
        } else {
            // insert
            $query = "INSERT INTO holiday_timings (date, start_time_1, end_time_1, start_time_2, end_time_2) 
                      VALUES ('$date', '$start1', '$end1', '$start2', '$end2')";
        }

        mysqli_query($conn, $query);
    }

         header("Location:../managetimings.php?Massage=Sucessfully updated timings."); 
    exit;
}


if(isset($_POST['btnSubmit_imprint'])){
       include('../connection.php');
    $imprint = mysqli_real_escape_string($conn, $_POST['imprint']);
    $id = $_POST['id'];


             $sqladd = "UPDATE `imprint` SET `imprint`='$imprint' WHERE `id` = '$id'";
             $add = mysqli_query($conn,$sqladd);
             if($add){
                 header("Location:../imprint.php?Massage=Sucessfully Updated"); 
           
            
        }
        

    
}


if(isset($_POST['btnSubmit_aboutUs'])){
     include('../connection.php');
    $about = mysqli_real_escape_string($conn, $_POST['about']);
    $id = $_POST['id'];

       include('../connection.php');

             $sqladd = "UPDATE `about_us` SET `about`='$about' WHERE `id` = '$id'";
             $add = mysqli_query($conn,$sqladd);
             if($add){
                 header("Location:../about_us.php?Massage=Sucessfully Updated"); 
           
            
        }
        

    
}
if (isset($_POST['btn_update_user'])) {

    include('../connection.php'); // Make sure this defines $conn

    // Get data from form
    $user_id    = $_POST['user_id'];
    $full_name  = $_POST['full_name'];
    $email      = $_POST['email'];
    $phone      = $_POST['phone'];
    $password   = $_POST['password'];

    // Optional: sanitize inputs (recommended for security)
    $user_id    = mysqli_real_escape_string($conn, $user_id);
    $full_name  = mysqli_real_escape_string($conn, $full_name);
    $email      = mysqli_real_escape_string($conn, $email);
    $phone      = mysqli_real_escape_string($conn, $phone);
    $password   = mysqli_real_escape_string($conn, $password);
      $status     = mysqli_real_escape_string($conn, $_POST['status']); // new


    // Prepare the query
    $update_query = "
        UPDATE `users` 
        SET 
            `name` = '$full_name',
            `phone` = '$phone',
            `email` = '$email',
            `password` = '$password',
            `status` = '$status',
            `updated_at` = NOW()
        WHERE `id` = '$user_id'
    ";
    
    
    $update_result = mysqli_query($conn, $update_query);

 if ($update_result) {
    echo "<script>alert('User updated successfully'); window.location.href='../manageusers.php';</script>";
} else {
    echo "<script>alert('Error updating user: " . mysqli_error($conn) . "'); window.location.href='../manageusers.php';</script>";
}

}




if (isset($_POST['btn_insert_user'])) {

    include('../connection.php');

    $full_name    = $_POST['full_name'];
    $email        = $_POST['email'];
    $phone        = $_POST['phone'];
    $country_code = $_POST['country_code'];
    $password     = $_POST['password'];
    $role_id      = 3;
    $status       = 'active';
    $full_phone   = $country_code . $phone;



    $check_query = "SELECT `id` FROM `users` WHERE `email` = '$email'";
    $check_result = mysqli_query($conn, $check_query);

    if (mysqli_num_rows($check_result) > 0) {
        echo "<script>alert('User already exists');window.location.href='../manageusers.php'</script>";
    } else {
        $insert_query = "INSERT INTO `users` (`name`, `phone`, `country_code`, `email`, `password`, `role_id`, `status`, `created_at`, `updated_at`) 
        VALUES ('$full_name', '$full_phone', '$country_code', '$email', '$password', '$role_id', '$status', NOW(), NOW())";

        $insert_result = mysqli_query($conn, $insert_query);

        if ($insert_result) {
            echo "<script>alert('User inserted successfully');window.location.href='../manageusers.php'</script>";
        } else {
            echo "<script>alert('Error inserting user: " . mysqli_error($conn) . "');window.location.href='../manageusers.php'</script>";
        }
    }
}



if (isset($_POST['btn_Update_slider'])) {

    include('../connection.php');

    $id         = mysqli_real_escape_string($conn, $_POST['id']);
    $alt_name   = mysqli_real_escape_string($conn, $_POST['alt_name']);
    $MainCat    = mysqli_real_escape_string($conn, $_POST['MainCat']);
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);

    $image_update_sql = "";

    $target_dir = "../Uploads/";

    // =========================
    // IF IMAGE IS UPLOADED
    // =========================
    if (!empty($_FILES["slider_image"]["name"])) {

        // Validate image
        $imageInfo = getimagesize($_FILES["slider_image"]["tmp_name"]);

        if ($imageInfo === false) {
            header("Location: ../manageSliders.php?Massage=" . urlencode("Invalid image file."));
            exit;
        }

        $width  = $imageInfo[0];
        $height = $imageInfo[1];

        // Dimension check
        if ($width != 1280 || $height != 528) {
            header("Location: ../manageSliders.php?Massage=" . urlencode("Image dimension must be exactly 1280 x 528 pixels."));
            exit;
        }

        // File size check
        if ($_FILES["slider_image"]["size"] > 500000000) {
            header("Location: ../manageSliders.php?Massage=" . urlencode("File too large."));
            exit;
        }

        // Extension check
        $imageFileType = strtolower(pathinfo($_FILES["slider_image"]["name"], PATHINFO_EXTENSION));

        $allowed = ["jpg", "jpeg", "png", "gif", "webp"];

        if (!in_array($imageFileType, $allowed)) {
            header("Location: ../manageSliders.php?Massage=" . urlencode("Only JPG, JPEG, PNG, GIF & WEBP files are allowed."));
            exit;
        }

        // Get old image
        $oldQuery = mysqli_query($conn, "SELECT img FROM sliders WHERE id='$id'");
        $oldData  = mysqli_fetch_assoc($oldQuery);

        // New WebP file name
        $filewithnewname = date("YmdHis") . "_Slider.webp";
        $destinationPath = $target_dir . $filewithnewname;

        // Convert to WebP
        if (convertToWebp($_FILES["slider_image"]["tmp_name"], $destinationPath, 80)) {

            // Delete old image
            if (!empty($oldData['img']) && file_exists($target_dir . $oldData['img'])) {
                unlink($target_dir . $oldData['img']);
            }

            $image_update_sql = ", `img`='$filewithnewname'";

        } else {
            header("Location: ../manageSliders.php?Massage=" . urlencode("Failed to convert image to WebP."));
            exit;
        }
    }

    // =========================
    // UPDATE QUERY
    // =========================
    $sql = "UPDATE sliders SET 
                alt_name='$alt_name',
                type='$MainCat',
                product_id='$product_id'
                $image_update_sql
            WHERE id='$id'";

    $result = mysqli_query($conn, $sql);

    if ($result) {

        header("Location: ../manageSliders.php?Massage=" . urlencode("Updated successfully."));
        exit;

    } else {

        header("Location: ../manageSliders.php?Massage=" . urlencode("Error updating slider: " . mysqli_error($conn)));
        exit;
    }
}

if(isset($_POST['btn_insert_code'])){

    include('../connection.php');
    
    $code  = mysqli_real_escape_string($conn, $_POST['code']);
    $value = mysqli_real_escape_string($conn, $_POST['value']);
    $usage_limit = mysqli_real_escape_string($conn, $_POST['usage_limit']);
    // $used_count = mysqli_real_escape_string($conn, $_POST['used_count']);
    $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
    $end_date = mysqli_real_escape_string($conn, $_POST['end_date']);
    $status = mysqli_real_escape_string($conn, $_POST['status']); 
    $eligible_users_date = mysqli_real_escape_string($conn, $_POST['eligible_users_date']);
    $min_order = mysqli_real_escape_string($conn, $_POST['min_order']);
    $start_date_order = mysqli_real_escape_string($conn, $_POST['start_date_order']); 
    $end_date_order = mysqli_real_escape_string($conn, $_POST['end_date_order']);
        $user_order_value = mysqli_real_escape_string($conn, $_POST['user_order_value']);
    
    
 $insert_sql = "INSERT INTO `promo_codes`(`code`, `value`, `usage_limit`, `used_count`, `min_order`, `start_date`, `end_date`,`eligible_users_date`,`start_date_order`, `end_date_order`, `user_order_value`,`status`) 
                   VALUES ('$code','$value','$usage_limit',0,'$min_order','$start_date','$end_date','$eligible_users_date','$start_date_order', '$end_date_order','$user_order_value', '$status')";

    
    $execute = mysqli_query($conn, $insert_sql);
    if($execute){
             echo "<script>alert('Promo Code added successfully');window.location.href='../manage_promocode.php'</script>";
    }else{
         echo "<script>alert('Error inserting codes: " . mysqli_error($conn) . "');window.location.href='../manage_promocode.php'</script>";
    }
}



if (isset($_POST['btn_update_code'])) {
    include('../connection.php');
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $code = mysqli_real_escape_string($conn, $_POST['code']);
    $value = mysqli_real_escape_string($conn, $_POST['value']);
    $usage_limit = mysqli_real_escape_string($conn, $_POST['usage_limit']);
    $used_count = mysqli_real_escape_string($conn, $_POST['used_count']);
    $min_order = mysqli_real_escape_string($conn, $_POST['min_order']);
    $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
    $end_date = mysqli_real_escape_string($conn, $_POST['end_date']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $eligible_users_date = mysqli_real_escape_string($conn, $_POST['eligible_users_date']);
    $start_date_order = mysqli_real_escape_string($conn, $_POST['start_date_order']); 
    $end_date_order = mysqli_real_escape_string($conn, $_POST['end_date_order']); 
    $user_order_value = mysqli_real_escape_string($conn, $_POST['user_order_value']);
 
    $sql = "UPDATE `promo_codes` SET `code`='$code',`value`='$value',`usage_limit`='$usage_limit',`used_count`='$used_count',`min_order`='$min_order',`start_date`='$start_date',`end_date`='$end_date',`status`='$status', `eligible_users_date` = '$eligible_users_date', `start_date_order`= '$start_date_order', `end_date_order`='$end_date_order',`user_order_value` = '$user_order_value' WHERE  `id` = '$id'";
    $result = mysqli_query($conn, $sql);

    if ($result) {
     echo "<script>alert('Updated successfully');window.location.href='../manage_promocode.php'</script>";
    } else {
        echo "<script>alert('Error updating codes: " . mysqli_error($conn) . "');window.location.href='../manage_promocode.php'</script>";
    }
}


// for the delete of table
if(isset($_POST['btn_delete_code'])){
    include('../connection.php');
    $id = $_POST['id'];
    $sql = "DELETE FROM `promo_codes` WHERE `id` = '$id'";
    $result = mysqli_query($conn, $sql);
    if($result){
        header("Location:../manage_promocode.php?Massage=Sucessfully Deleted");
    }
}



if (isset($_POST['btn_save_cashback'])) {
include('../connection.php');
    $cashback = isset($_POST['cashback_percenatge']) ? floatval($_POST['cashback_percenatge']) : 0;
    $cashback_status = isset($_POST['status']) ? 1 : 0;
    $cap_amount = isset($_POST['cap_amount']) ? $_POST['cap_amount'] : 0;


    $check_row = mysqli_query($conn, "SELECT * FROM cash_back");

    if (mysqli_num_rows($check_row) > 0) {

        $sql = "UPDATE cash_back SET cashback_percenatge = '$cashback', status = '$cashback_status', cap_amount = '$cap_amount'";
    } else {

        $sql = "INSERT INTO cash_back (cashback_percenatge, status, cap_amount) VALUES ('$cashback', '$cashback_status', '$cap_amount')";
    }

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Cashback settings updated successfully!'); window.location.href='../manage_cashback.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}


// if (isset($_POST['ProID'])) {
//     include('../connection.php');

//     $ProdID = intval($_POST['ProID']); // Use intval for better security
//     $target_dir = "../Uploads/";
//     $originalFileName = basename($_FILES["updatedImage"]["name"]);
//     $imageFileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

//     // Validate file size
//     if ($_FILES["updatedImage"]["size"] > 500000000) {
//         echo json_encode(['success' => false, 'message' => 'Sorry, your file is too large.']);
//         exit;
//     }

//     // Allowed file types
//     if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
//         echo json_encode(['success' => false, 'message' => 'Only JPG, JPEG, PNG & GIF files are allowed.']);
//         exit;
//     }

//     // Escape $ProdID for use in the SQL query
//     $ProdID = mysqli_real_escape_string($conn, $ProdID);

//     // Get product name and current image
//     $get_file_name = "SELECT name, img FROM products WHERE id = '$ProdID'";
//     $result = mysqli_query($conn, $get_file_name);

//     if (mysqli_num_rows($result) > 0) {
//         $Data = mysqli_fetch_assoc($result);
//         $productName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $Data['name']); // Sanitize product name
//         $uniqueID = uniqid(); // Generate a unique ID
//         $image_name = $productName . "_" . $ProdID . "_" . $uniqueID . "." . $imageFileType;

//         // If a previous image exists, remove it
//         if (!empty($Data['img'])) {
//             $existingImagePath = $target_dir . $Data['img'];
//             if (file_exists($existingImagePath)) {
//                 if (!unlink($existingImagePath)) {
//                     echo json_encode(['success' => false, 'message' => 'Failed to delete old image.']);
//                     exit;
//                 }
//             }
//         }

//         // Attempt to move uploaded file
//         if (move_uploaded_file($_FILES["updatedImage"]["tmp_name"], $target_dir . $image_name)) {
//             // Update the database with the new image name
//             $update = "UPDATE products SET img = '$image_name' WHERE id = '$ProdID'";
//             if (mysqli_query($conn, $update)) {
//                 echo json_encode(['success' => true, 'productId' => $ProdID, 'newImageName' => $image_name]);
//             } else {
//                 echo json_encode(['success' => false, 'message' => 'Database update failed.']);
//             }
//         } else {
//             echo json_encode(['success' => false, 'message' => 'Error uploading the file.']);
//         }

//     } else {
//         echo json_encode(['success' => false, 'message' => 'Product not found.']);
//     }
// }





if (isset($_POST['ProID'])) {

    include('../connection.php');

    $ProdID = intval($_POST['ProID']);
    $target_dir = "../Uploads/";

    // Check file exists
    if (!isset($_FILES["updatedImage"]) || $_FILES["updatedImage"]["error"] != 0) {

        echo json_encode([
            'success' => false,
            'message' => 'No image uploaded.'
        ]);

        exit;
    }

    // Allowed extensions
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    $originalFileName = basename($_FILES["updatedImage"]["name"]);

    $imageFileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

    // Validate extension
    if (!in_array($imageFileType, $allowedTypes)) {

        echo json_encode([
            'success' => false,
            'message' => 'Only JPG, JPEG, PNG, GIF & WEBP files are allowed.'
        ]);

        exit;
    }

    // Validate size
    if ($_FILES["updatedImage"]["size"] > 500000000) {

        echo json_encode([
            'success' => false,
            'message' => 'File is too large.'
        ]);

        exit;
    }

    // Get product
    $get_file_name = "SELECT name, img FROM products WHERE id = '$ProdID'";

    $result = mysqli_query($conn, $get_file_name);

    if (mysqli_num_rows($result) > 0) {

        $Data = mysqli_fetch_assoc($result);

        $productName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $Data['name']);

        $uniqueID = uniqid();

        // Save as webp
        $image_name = $productName . "_" . $ProdID . "_" . $uniqueID . ".webp";

        $destination = $target_dir . $image_name;

        // Delete old image
        if (!empty($Data['img'])) {

            $existingImagePath = $target_dir . $Data['img'];

            if (file_exists($existingImagePath)) {
                unlink($existingImagePath);
            }
        }

        $tmpFile = $_FILES["updatedImage"]["tmp_name"];

        // Convert image
        if (convertToWebp($tmpFile, $destination, 80)) {

            // Update DB
            $update = "UPDATE products SET img = '$image_name' WHERE id = '$ProdID'";

            if (mysqli_query($conn, $update)) {

                echo json_encode([
                    'success' => true,
                    'productId' => $ProdID,
                    'newImageName' => $image_name
                ]);

            } else {

                echo json_encode([
                    'success' => false,
                    'message' => 'Database update failed.'
                ]);
            }

        } else {

            echo json_encode([
                'success' => false,
                'message' => 'Failed to convert image to WEBP.'
            ]);
        }

    } else {

        echo json_encode([
            'success' => false,
            'message' => 'Product not found.'
        ]);
    }
}


if (isset($_POST['btn_update_table'])) {

    include('../connection.php');

    $tbl_id = mysqli_real_escape_string($conn, $_POST['tbl_id']);
    $tbl_name = mysqli_real_escape_string($conn, $_POST['table_name']);
    $tbl_seats = mysqli_real_escape_string($conn, $_POST['seats']);
    $tbl_status = mysqli_real_escape_string($conn, $_POST['status']);
    $tbl_min = mysqli_real_escape_string($conn, $_POST['min']);
    $tbl_maximum = mysqli_real_escape_string($conn, $_POST['maximum']);



//  $slotsData = [];
//     if (!empty($_POST['slots']['date'])) {
//         foreach ($_POST['slots']['date'] as $index => $date) {
//             if (!empty($date) && !empty($_POST['slots']['start'][$index]) && !empty($_POST['slots']['end'][$index])) {
//                 $slotsData[] = [
//                     "date"  => $date,
//                     "start" => $_POST['slots']['start'][$index],
//                     "end"   => $_POST['slots']['end'][$index]
//                 ];
//             }
//         }
//     }
//     $time_slots_json = mysqli_real_escape_string($conn, json_encode($slotsData));
    
    
    $tbl_img = '';
    $target_dir = "../Uploads/";
    $uploadOk = 1;

    // Check if an image is uploaded
    if (!empty($_FILES["table_image"]["name"])) {
        $target_file = $target_dir . basename($_FILES["table_image"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Validate file size
        if ($_FILES["table_image"]["size"] > 50000000) {
            echo "<script>alert('Sorry, your file is too large.');window.location.href='../manage_tables.php'</script>";
            $uploadOk = 0;
        }

        // Validate file type
        if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            echo "<script>alert('Sorry, only JPG, JPEG, PNG, GIF, and WEBP files are allowed.');window.location.href='../manage_tables.php'</script>";
            $uploadOk = 0;
        }

        if ($uploadOk == 1) {
            $filewithnewname = date("YmdHis") . "_Table." . $imageFileType;
            if (move_uploaded_file($_FILES["table_image"]["tmp_name"], $target_dir . $filewithnewname)) {
                $tbl_img = $filewithnewname;
            } else {
                echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_tables.php'</script>";
            }
        }
    }

    // Build SQL query dynamically
    if (!empty($tbl_img)) {
        // Update with table_image if a new image is uploaded
        $sql = "UPDATE `tables` SET `table_name`='$tbl_name', `seats`='$tbl_seats', `status`='$tbl_status', `min` = '$tbl_min', `maximum` = '$tbl_maximum', `table_image`='$tbl_img' WHERE `id`='$tbl_id'";
    } else {
        // Update without modifying table_image if no image is uploaded
        $sql = "UPDATE `tables` SET `table_name`='$tbl_name', `seats`='$tbl_seats', `min` = '$tbl_min', `maximum` = '$tbl_maximum', `status`='$tbl_status' WHERE `id`='$tbl_id'";
    }

    // Execute query
    $result = mysqli_query($conn, $sql);

    if ($result) {
     echo "<script>alert('Updated successfully');window.location.href='../manage_tables.php'</script>";
    } else {
        echo "<script>alert('Error updating table: " . mysqli_error($conn) . "');window.location.href='../manage_tables.php'</script>";
    }
}


// for the delete of table
if(isset($_POST['btn_delete_tbl'])){
    include('../connection.php');
    $id = $_POST['table_id'];
    $sql = "DELETE FROM `tables` WHERE `id` = '$id'";
    $result = mysqli_query($conn, $sql);
    if($result){
        header("Location:../manage_tables.php?Massage=Sucessfully Deleted");
    }else{
        echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_tables.php'</script>";
    }

}

// for the insertion of new table 

if (isset($_POST['btn_insert_table'])) {
//     error_reporting(E_ALL);
// ini_set('display_errors', 1);
  include('../connection.php');
session_start();
  $table_name = $_POST['table_name'];
  $table_seats = $_POST['seats'];
  $table_image = $_POST['table_image'];
  $min = $_POST['min'];
  $maximum = $_POST['maximum'];
  $branch_id = $_SESSION['branch_id'];



//  $slotsData = [];
//     if (!empty($_POST['slots']['date'])) {
//         foreach ($_POST['slots']['date'] as $index => $date) {
//             if (!empty($date) && !empty($_POST['slots']['start'][$index]) && !empty($_POST['slots']['end'][$index])) {
//                 $slotsData[] = [
//                     "date"  => $date,
//                     "start" => $_POST['slots']['start'][$index],
//                     "end"   => $_POST['slots']['end'][$index]
//                 ];
//             }
//         }
//     }
//     $time_slots_json = mysqli_real_escape_string($conn, json_encode($slotsData));

  $target_dir = "../Uploads/";
  $target_file = $target_dir . basename($_FILES["table_image"]["name"]);
  $uploadOk = 1;
  $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
  if ($_FILES["table_image"]["size"] > 8000000) {
    echo "<script>alert('Sorry, your file is too large.');window.location.href='../manage_tables.php'</script>";
    $uploadOk = 0;
  }
  if (
    $imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
    && $imageFileType != "gif"
  ) {

    echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.');window.location.href='../manage_tables.php'</script>";
    $uploadOk = 0;
  }

  if ($uploadOk == 0) {
    echo "<script>alert('Sorry, your file was not uploaded.');window.location.href='../manage_tables.php'</script>";
  } else {
    $filewithnewname =  date("Ymdis") . "_Table." . $imageFileType;
    if (move_uploaded_file($_FILES["table_image"]["tmp_name"], $target_dir . $filewithnewname)) {
      $table_image = $filewithnewname;
    } else {
      echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_tables.php'</script>";
    }
  }
$sql = "INSERT INTO `tables`(`table_name`, `seats`, `table_image`, `branch_id`,`status`,`min`, `maximum`, `created_at`, `updated_at`) 
        VALUES ('$table_name', '$table_seats', '$table_image', '$branch_id', 'available', '$min', '$maximum', NOW(), NOW())";

  $result = mysqli_query($conn, $sql);
  if ($result) {

  header("Location:../manage_tables.php?Massage=Sucessfully Inserted");
  } else {
    echo "<script>alert('Sorry, there was an error uploading your file.');window.location.href='../manage_tables.php'</script>";
  }
}


// for the insertion of Sub Categories
// if (isset($_POST['btnSubmit_insertCategories'])) {
//   include('../connection.php');
// //   include('../assets/config.php');
//         error_reporting(E_ALL);
// ini_set('display_errors', 1);
//   $cat_name = $_POST['CatName'];
//   $target_dir = "../Uploads/";
//   $target_file = $target_dir . basename($_FILES["CatImage"]["name"]);
//   $uploadOk = 1;
//   $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
//   if ($_FILES["CatImage"]["size"] > 8000000) {
//     echo "<script>alert('Sorry, your file is too large.');window.location.href='../addmaincat.php'</script>";
//     $uploadOk = 0;
//   }

//   if (
//     $imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
//     && $imageFileType != "gif"
//   ) {

//     echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.');window.location.href='../addmaincat.php'</script>";
//     $uploadOk = 0;
//   }

//   if ($uploadOk == 0) {
//     echo "<script>alert('Sorry, your file was not uploaded.');window.location.href='../addmaincat.php'</script>";
//   } else {
//     $filewithnewname =  date("Ymdis") . "_Main_Cat." . $imageFileType;
//     if (move_uploaded_file($_FILES["CatImage"]["tmp_name"], $target_dir . $filewithnewname)) {
//       // echo "The file ". htmlspecialchars( basename( $_FILES["CatImage"]["name"])). " has been uploaded.";
      
//       $cat_name = mysqli_real_escape_string($conn, $cat_name);
// $filewithnewname = mysqli_real_escape_string($conn, $filewithnewname);

//       $sql = "INSERT INTO `categories`(`name`, `img`) VALUES ('$cat_name','$filewithnewname')";
//       $result = mysqli_query($conn, $sql);


//       if ($result) {
//         $monitor_sql = "INSERT INTO `website_requests` (`website_name`, `status`, `created_at`, `updated_at`) 
//                             VALUES ('pizzablitz', '1' ,NOW(),NOW())";
//         $monitor_update = mysqli_query($conn, $monitor_sql);

//         if ($monitor_update) {
//           header("Location:../viewcategories.php?Massage=Sucessfully added new category.");
//         } else {
//           die("Error updating monitoring database: " . mysqli_error($monitor_con));
//         }
//       }else{
//         echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
//       }
//     } else {

//       echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
//     }
//   }
 
// }
  
  
  if (isset($_POST['btnSubmit_insertCategories'])) {

    include('../connection.php');

    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    $cat_name = mysqli_real_escape_string($conn, $_POST['CatName']);

    $target_dir = "../Uploads/";

    // Check image exists
    if (!isset($_FILES["CatImage"]) || $_FILES["CatImage"]["error"] != 0) {

        echo "<script>
                alert('Please select an image.');
                window.location.href='../addmaincat.php';
              </script>";
        exit;
    }

    $originalFileName = basename($_FILES["CatImage"]["name"]);

    $imageFileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    // Validate size
    if ($_FILES["CatImage"]["size"] > 8000000) {

        echo "<script>
                alert('Sorry, your file is too large.');
                window.location.href='../addmaincat.php';
              </script>";
        exit;
    }

    // Validate extension
    if (!in_array($imageFileType, $allowedTypes)) {

        echo "<script>
                alert('Only JPG, JPEG, PNG, GIF & WEBP files are allowed.');
                window.location.href='../addmaincat.php';
              </script>";
        exit;
    }

    // Generate WEBP file name
    $cleanCategoryName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $cat_name);

    $filewithnewname = date("YmdHis") . "_" . $cleanCategoryName . ".webp";

    $destination = $target_dir . $filewithnewname;

    $tmpFile = $_FILES["CatImage"]["tmp_name"];

    // Convert image to WEBP
    if (convertToWebp($tmpFile, $destination, 80)) {

        $filewithnewname = mysqli_real_escape_string($conn, $filewithnewname);

        $sql = "INSERT INTO `categories`
        (
            `name`,
            `img`
        )
        VALUES
        (
            '$cat_name',
            '$filewithnewname'
        )";

        $result = mysqli_query($conn, $sql);

        if ($result) {

            $monitor_sql = "INSERT INTO `website_requests`
            (
                `website_name`,
                `status`,
                `created_at`,
                `updated_at`
            )
            VALUES
            (
                'pizzablitz',
                '1',
                NOW(),
                NOW()
            )";

            $monitor_update = mysqli_query($conn, $monitor_sql);

            if ($monitor_update) {

                header("Location:../viewcategories.php?Massage=Successfully added new category.");

            } else {

                echo "<script>
                        alert('Monitoring database update failed.');
                        window.location.href='../addmaincat.php';
                      </script>";
            }

        } else {

            // Delete image if DB insert fails
            if (file_exists($destination)) {
                unlink($destination);
            }

            echo "<script>
                    alert('Database insert failed.');
                    window.location.href='../addmaincat.php';
                  </script>";
        }

    } else {

        echo "<script>
                alert('Failed to convert image to WEBP.');
                window.location.href='../addmaincat.php';
              </script>";
    }
}
if (isset($_POST['updateAddonTitle'])) {
    include('../connection.php');

    $ao_id = intval($_POST['ao_id']);
    $ao_title = mysqli_real_escape_string($conn, $_POST['ao_title']);$frontend_ao_title = mysqli_real_escape_string($conn,$_POST['frontend_ao_title']);

    // 1. addon_list table update
    $sql_main = "UPDATE `addon_list` SET `ao_title` = '$ao_title' WHERE `ao_id` = $ao_id";
    $update_main = mysqli_query($conn,$sql_main);

    // 2. addon_sublist table ki sabhi matching rows me frontend title update
    $sql_sub = "UPDATE `addon_sublist` SET `ao_title` = '$frontend_ao_title' WHERE `ao_id` = $ao_id";
    $update_sub = mysqli_query($conn,$sql_sub);

    if ($update_main &&$update_sub) {
        header("Location: ../view_addons.php?Massage=Sucessfully updated Addon.");
        exit();
    } else {
        echo "Error updating record: " . mysqli_error($conn);
    }
}





if (isset($_POST['btnUpdateImage'])) {
    include('../connection.php');

    $CatID = $_POST['CatID'];
    $target_dir = "../Uploads/";

    $imageFileType = strtolower(pathinfo($_FILES["updatedImage"]["name"], PATHINFO_EXTENSION));
    $newFileName = uniqid("cat_") . "." . $imageFileType;
    $target_file = $target_dir . $newFileName;
    $uploadOk = 1;

    // Validate file size
    if ($_FILES["updatedImage"]["size"] > 500000) {
        echo "<script>alert('Sorry, your file is too large.')</script>";
        $uploadOk = 0;
    }

    // Validate file type
    if (!in_array($imageFileType, ["jpg", "jpeg", "png", "gif"])) {
        echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')</script>";
        $uploadOk = 0;
    }

    if ($uploadOk == 0) {
        echo "<script>alert('Sorry, your file was not uploaded.')</script>";
    } else {
        $get_file_name = "SELECT `img` FROM `categories` WHERE `id` = $CatID";
        $ex_file_name = mysqli_query($conn, $get_file_name);

        if (mysqli_num_rows($ex_file_name) > 0) {
            $Data = mysqli_fetch_array($ex_file_name);
            if (move_uploaded_file($_FILES["updatedImage"]["tmp_name"], $target_file)) {
            
                $update_sql = "UPDATE `categories` SET `img`='$newFileName' WHERE `id` = '$CatID'";
                $exec_update_sql = mysqli_query($conn, $update_sql);

                if ($exec_update_sql) {
                                 header("Location: ../viewcategories.php?Massage=Category Updated Successfully");
                } else {
                    echo "<script>alert('Failed to update database.')</script>";
                }

            } else {
                echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
            }
        } else {
            echo "<script>alert('Category not found.')</script>";
        }
    }
}



// if(isset($_POST['btnUpdateProdImage'])){
// include('../connection.php');
//     include('../assets/config.php'); 
 
//   $ProdID = $_POST['ProID'];
//   $target_dir = "../Uploads/";
//   $target_file = $target_dir . basename($_FILES["updatedImage"]["name"]);
//   $uploadOk = 1;
//   $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
  
//   if ($_FILES["updatedImage"]["size"] > 500000) {
//   echo "<script>alert('Sorry, your file is too large.')</script>";
//     $uploadOk = 0;
//   }
  
//   if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif"  && $imageFileType != "webp") {
      
//       echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.');window.location.href='../manageproducts.php'</script>";
//       $uploadOk = 0;
//     }
    
//   if ($uploadOk == 0) {
//       echo "<script>alert('Sorry, your file was not uploaded.');window.location.href='../manageproducts.php'</script>";
//     } else {
//       $get_file_name = "SELECT  `img` , `name`, `id`  FROM `products` WHERE `id` = $ProdID";
//       $ex_file_name = mysqli_query($conn,$get_file_name);
//       if(mysqli_num_rows($ex_file_name)>0){
//           $Data = mysqli_fetch_array($ex_file_name);
//         //   $image_name = $Data['img'];
//           $image_name = $Data['name']."_".$Data['id'].".".$imageFileType;
//           if (move_uploaded_file($_FILES["updatedImage"]["tmp_name"], $target_dir.$image_name)) {
//               $update = "UPDATE `products` SET `img` = '$image_name' WHERE `id` = $ProdID";
//               $update_ex = mysqli_query($conn,$update);
//               echo "The file ". htmlspecialchars( basename( $_FILES["updatedImage"]["name"])). " has been updated.";
               
//                 if($update){
//                      $monitor_sql = "INSERT INTO `website_requests` (`website_name`, `status`, `created_at`, `updated_at`) 
//                                     VALUES ('burgerpoint', '1' ,NOW(),NOW())";
//                     $monitor_update = mysqli_query($connn, $monitor_sql);
            
//                     if ($monitor_update) {
//                         header("Location:../manageproducts.php?&Massage=Sucessfully updated product.");
//                     } else {
//                         die("Error updating monitoring database: " . mysqli_error($monitor_con));
//                     }
                    
//                 }
   
            
//           } else {
           
//             echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
//           }
//       }
      
//   }
   
// }



// if(isset($_POST['btnUpdateSubCatImage'])){
// include('../connection.php');
//   session_start();
//   $CatID = $_POST['CatID'];
//   $target_dir = "../Uploads/";
//   $target_file = $target_dir . basename($_FILES["updatedImage"]["name"]);
//   $uploadOk = 1;
//   $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
  
//   if ($_FILES["updatedImage"]["size"] > 500000) {
//   echo "<script>alert('Sorry, your file is too large.')</script>";
//     $uploadOk = 0;
//   }
  
//   if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
//     && $imageFileType != "gif" ) {
      
//       echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')</script>";
//       $uploadOk = 0;
//     }
    
//   if ($uploadOk == 0) {
//       echo "<script>alert('Sorry, your file was not uploaded.')</script>";
//     } else {
//       $get_file_name = "SELECT  `img`  FROM `sub_categories` WHERE `id` = $CatID";
//       $ex_file_name = mysqli_query($conn,$get_file_name);
//       if(mysqli_num_rows($ex_file_name)>0){
//           $Data = mysqli_fetch_array($ex_file_name);
//           $image_name = $Data['img'];
//           if (move_uploaded_file($_FILES["updatedImage"]["tmp_name"], $target_dir.$image_name)) {
//             echo "The file ". htmlspecialchars( basename( $_FILES["CatImage"]["name"])). " has been updated.";
           
//               header("Location:../SubCat.php?Massage=Sucessfully updated sub category.");
            
//           } else {
           
//             echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
//           }
//       }
      
//   }
   
// }


if (isset($_POST['btnUpdateSubCatImage'])) {
    include('../connection.php');
    session_start();

    $CatID = $_POST['CatID'];
    $target_dir = "../Uploads/";
    $timestamp = date("YmdHis"); // Format: 202502282924 (YearMonthDayHourMinuteSecond)
    $imageFileType = strtolower(pathinfo($_FILES["updatedImage"]["name"], PATHINFO_EXTENSION));

    // Validate file size
    if ($_FILES["updatedImage"]["size"] > 5000000) {
        echo "<script>alert('Sorry, your file is too large.')</script>";

    }

    // Allow only specific file types
    if (!in_array($imageFileType, ["jpg", "jpeg", "png", "gif"])) {
        echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')</script>";
    }

    // Generate the new file name: 202502282924_Sub_Cat.jpg
    $new_image_name = $timestamp . "_Sub_Cat." . $imageFileType;
    $target_file = $target_dir . $new_image_name;

    // Fetch existing image name
    $get_file_name = "SELECT `img` FROM `sub_categories` WHERE `id` = $CatID";
    $ex_file_name = mysqli_query($conn, $get_file_name);


        if (move_uploaded_file($_FILES["updatedImage"]["tmp_name"], $target_file)) {
            $update_query = "UPDATE `sub_categories` SET `img` = '$new_image_name' WHERE `id` = $CatID";
            if (mysqli_query($conn, $update_query)) {
                header("Location: ../SubCat.php?Message=Successfully updated sub category.");
            } else {
                echo "<script>alert('Database update failed.')</script>";
            }
        } else {
            echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
        }
   
}



if(isset($_POST['BtnSendpush']))
{
    include('../connection.php');
    $v = $_POST['checkbox'];
    $user_idxx =$_POST['user_id'];
    $purpose = $_POST['purpose'];
    $connt = mysqli_real_escape_string($conn, $_POST['content']);
    $playerId = [];
    $subject = '';
    
    foreach($v as $i)
    {
        $user_id = $i;
        
        $insert = "INSERT INTO `notification`(`user_id`, `content`, `purpose`) VALUES ($user_id,'$connt','$purpose')";
         mysqli_query($conn,$insert);
        
        $sql_get_token = "SELECT `name`, `notification_token` FROM `users` WHERE `id`=$user_id";
        $ex = mysqli_query($conn,$sql_get_token);
        $Data = mysqli_fetch_array($ex);
         $Data['notification_token'];
        array_push($playerId, $Data['notification_token']);   
    }
              $conntent = array
              (
                    "en" => $connt
                    );
                    

                $fields = array(
                    'app_id' => $ONE_SIGNAL_APP_ID,
                     'include_player_ids' => $playerId,
                    'data' => array("foo" => "NewMassage","Id" => 1),
                    'large_icon' =>"ic_launcher_round.png",
                    'contents' => $conntent
                );

                $fields = json_encode($fields);
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8',
                                                               "Authorization: Basic $ONE_SIGNAL_AUTH_KEY"));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
                curl_setopt($ch, CURLOPT_HEADER, FALSE);
                curl_setopt($ch, CURLOPT_POST, TRUE);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);    

                $response = curl_exec($ch);
                curl_close($ch);
                header("Location:../SendNotifications.php?Massage=Sucessfully sent notification.");
    
}

if(isset($_POST['BtnSendGift']))
{
    include('../connection.php');
    $selectedusers = $_POST['checkbox'];
    $given_points = number_format($_POST['given_points'],2);
    $connt = mysqli_real_escape_string($conn, $_POST['content']);
    $campaign_tittle = trim($_POST['campaign_tittle']);
    $users = [];
    
    
    $create_campaign_sql = "INSERT INTO `tbl_campaigns`(`campaign_tittle`, `points`) VALUES ('$campaign_tittle', $given_points)";
    $create_campaign = mysqli_query($conn,$create_campaign_sql);
    $last_id = mysqli_insert_id($conn);
    
    foreach($selectedusers as $userid)
    {
        
        $sql_users = "SELECT `name`, `notification_token` , `amount` , `email` FROM `users` WHERE `id`=$userid";
        $ex = mysqli_query($conn,$sql_users);
        $Data = mysqli_fetch_array($ex);
         $token  = $Data['notification_token'];
         $name  = $Data['name'];
         $email  = $Data['email'];
         $current_amount  = $Data['amount'];
         if($token != null && $token != ''){
            array_push($users, $Data['notification_token']);   
         }
        
        $new_amount = number_format(($given_points +  $current_amount), 2);
        
        $sql_update_user = "UPDATE `users` SET `amount` ='$new_amount' WHERE `id` =$userid";
        $ex_update = mysqli_query($conn,$sql_update_user);
        if($ex_update){
            $randomNumber = random_int(100000, 999999);
            $english_message = "You are awarded with €$given_points by $APP_NAME";
            $german_message = "Sie wurden vom $APP_NAME mit €$given_points ausgezeichnet.";
            $sql_transaction = "INSERT INTO `tbl_transaction`(`user_id`, `transaction_id`, `amount`, `type`, `message`, `english_message`, `transaction_type`) VALUES ($userid,'$randomNumber', $given_points, 'credit','$german_message','$english_message','wallet')";
            $ex = mysqli_query($conn,$sql_transaction);
            
            
            $sql_campaign = "INSERT INTO `tbl_campaigns_details`(`campaign_id`, `email`, `user_id`) VALUES ('$last_id' ,'$email' ,'$userid')";
            $ex_campaign = mysqli_query($conn,$sql_campaign);
            
           
        }
        
    }
    if (!empty($users)) {
        $conntent = array
          (
                "en" => $connt
                );
        $fields = array(
            'app_id' => $ONE_SIGNAL_APP_ID,
             'include_player_ids' => $users,
            'data' => array("foo" => "NewMassage","Id" => 1),
            'large_icon' =>"ic_launcher_round.png",
            'contents' => $conntent
        );
    
        $fields = json_encode($fields);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8',
                                                      "Authorization: Basic $ONE_SIGNAL_AUTH_KEY"));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);    
    
        $response = curl_exec($ch);
        curl_close($ch);
        header("Location:../marketing_tool.php?Massage=Sucessfully sent points.");
    }
}

if(isset($_GET['SendEmailButton']))
{
    include('../connection.php');
    $campaign_id = $_GET['campaign_id'];
    $sql = "SELECT details.id , details.email , `campaign_id` , `emails_sent` , users.name , campaigns.points FROM `tbl_campaigns_details` as details INNER JOIN users ON users.id = details.user_id INNER JOIN tbl_campaigns as campaigns on details.campaign_id = campaigns.id WHERE details.status = 0 AND `campaign_id` = $campaign_id LIMIT 1; ";
    $ex = mysqli_query($conn,$sql);
    while($row = mysqli_fetch_array($ex)){
        $name = $row['name'];
        $email = $row['email'];
        $emails_sent = $row['emails_sent'];
        $id = $row['id'];
        $points = $row['points'];
        
                    $mail = new PHPMailer(true);

                    try {

                        $mail->isSMTP();
                        $mail->Host = 'smtp.hostinger.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'info@foodola.shop';
                        $mail->Password = 'md4bZ4]y';
                        $mail->SMTPSecure = 'TLS';
                        $mail->Port = 587;

                        $mail->setFrom('info@foodola.shop', $APP_NAME);
                        $mail->addAddress($email);

                        $mail->isHTML(true);

                        $mail->Subject = "You have a news from " . htmlspecialchars($APP_NAME);
                          $mail->Body = newsGiftTemplate($APP_NAME,$name,$BASE_URL,$FACEBOOK_URL,$INSTAGRAM_URL,$TWITTER_URL,$points, $LANG);
                        $mail->send();
                        $emails_sent = (int)$emails_sent + 1;
                        $updateSQL = "UPDATE `tbl_campaigns_details` SET `status` = 1 , `emails_sent` = $emails_sent WHERE `id` = $id";
                        $exUpdate = mysqli_query($conn,$updateSQL);
                        $data = [
                        "status" => 200,
                        "Message" => "Email sent successfully"
                        ];
                        echo json_encode($data);
                        
                    } catch (Exception $e) {
                        $data = [
                            "status" => 500,
                            "Message" => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"
                        ];
                        echo json_encode($data);
                    }
        
    }
    
}



if(isset($_POST['BtnOrderPlaced'])){
    include('../connection.php');
    $v = $_POST['checkbox'];
    $product_idxx =$_POST['product_id'];
    $amount_recieved = $_POST['amount_recieved'];
    $amount_return = $_POST['amount_return'];
    $payment_type = $_POST['payment_type'];

    $insert = "INSERT INTO `order_by_admin`(`product_id`, `amount_recieved`, `amount_return`,`payment_type`) VALUES ('$v','$amount_recieved','$amount_return','$payment_type')";
    mysqli_query($conn,$insert);

}


if(isset($_POST['btnSubmit_placeorder'])){
    include('../connection.php');
    $user_id = $_POST['user_id'];
    $total_amount =$_POST['total_amount'];
    $amount_recieved = $_POST['amount_recieved'];
    $amount_return = $_POST['amount_return'];
    $payment_type = $_POST['payment_type'];
    
    $new_user = $_POST['new_user'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    
    if($new_user == 1){
        
        $insert_user = "INSERT INTO `users`(`role_id`, `name`, `phone`, `email`, `password`) VALUES (3,'$name','$phone','$email','$password')";
        $execute_inser_user = mysqli_query($conn,$insert_user);
        
         $last_id = $conn->insert_id;
        
        if($execute_inser_user){
            
            $insert = "INSERT INTO `orders`(`user_id`, `status`, `order_total_price`, `payment_type`,`amount_recieved`,`amount_return`) VALUES ($last_id,'neworder',$total_amount,'$payment_type','$amount_recieved','$amount_return')";
            $result = mysqli_query($conn,$insert);
            
            
        
        }
    }else{
        
        $insert_order = "INSERT INTO `orders`(`user_id`, `status`, `order_total_price`, `payment_type`,`amount_recieved`,`amount_return`) VALUES ($user_id,'neworder',$total_amount,'$payment_type','$amount_recieved','$amount_return')";
        $resultx = mysqli_query($conn,$insert_order);
        
        
    }
    
    
    header("Location:../pos_reciept.php?Massage=Sucessfully added new order.");

    
    
}



// if(isset($_POST['btnSubmit_insertSubCategories'])){
// include('../connection.php');
//   session_start();
//   $cat_name = $_POST['CatName'];
//   $main_cat = $_POST['MainCat'];
//   $target_dir = "../Uploads/";
//   $target_file = $target_dir . basename($_FILES["CatImage"]["name"]);
//   $uploadOk = 1;
//   $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
  
//   if ($_FILES["CatImage"]["size"] > 500000) {
//   echo "<script>alert('Sorry, your file is too large.')</script>";
//     $uploadOk = 0;
//   }
  
//   if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
//     && $imageFileType != "gif" ) {
      
//       echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')</script>";
//       $uploadOk = 0;
//     }
    
//   if ($uploadOk == 0) {
//       echo "<script>alert('Sorry, your file was not uploaded.')</script>";
//     } else {
//       $filewithnewname =  date("Ymdis")."_Sub_Cat.".$imageFileType;    
//       if (move_uploaded_file($_FILES["CatImage"]["tmp_name"], $target_dir.$filewithnewname)) {
//          "The file ". htmlspecialchars( basename( $_FILES["CatImage"]["name"])). " has been uploaded.";
//         $sql = "INSERT INTO `sub_categories`(`category_id`, `name`, `img`) VALUES ($main_cat,'$cat_name','$filewithnewname')";
//         $result = mysqli_query($conn,$sql);
//         if($result){
//           header("Location:../addSubCat.php?Massage=Sucessfully added new category.");
//         }
//       } else {
       
//         echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
//       }
//   }
  
  

// }

// if (isset($_POST['btnSubmit_insertSubCategories'])) {
//     include('../connection.php');
//     session_start();
    
//   $cat_name = mysqli_real_escape_string($conn, $_POST['CatName']);
// $main_cat = mysqli_real_escape_string($conn, $_POST['MainCat']);
//     $target_dir = "../Uploads/";

//     // Upload category image
//     $catImageName = handleImageUpload($_FILES["CatImage"], $target_dir, "Sub_Cat");

//     // Upload banner image
//     $bannerImageName = handleImageUpload($_FILES["banner_image"], $target_dir, "Banner");

//     if ($catImageName && $bannerImageName) {
//         $sql = "INSERT INTO `sub_categories`(`category_id`, `name`, `img`, `banner_image`) VALUES ($main_cat, '$cat_name', '$catImageName', '$bannerImageName')";
//         $result = mysqli_query($conn, $sql);

//         if ($result) {
//             header("Location: ../addSubCat.php?Massage=Sucessfully Added New Sub Category.");
//         } else {
//             echo "<script>alert('Database error: Unable to insert record.')</script>";
//         }
//     }
// }

// Function to handle image uploads
// Function to handle image uploads
function handleImageUpload($file, $target_dir, $prefix)
{
    if ($file['error'] !== UPLOAD_ERR_OK) {

        echo "<script>
                alert('Error uploading file: {$file['name']}');
              </script>";

        return false;
    }

    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    // Allowed formats
    $allowedTypes = ["jpg", "jpeg", "png", "gif", "webp"];

    // Validate size
    if ($file["size"] > 5000000) {

        echo "<script>
                alert('File too large: {$file['name']}');
              </script>";

        return false;
    }

    // Validate extension
    if (!in_array($imageFileType, $allowedTypes)) {

        echo "<script>
                alert('Invalid file type for {$file['name']}');
              </script>";

        return false;
    }

    // Generate WEBP file name
    $newFileName = date("YmdHis") . "_{$prefix}.webp";

    $destination = $target_dir . $newFileName;

    // Convert image
    if (convertToWebp($file["tmp_name"], $destination, 80)) {

        return $newFileName;

    } else {

        echo "<script>
                alert('Failed to convert image: {$file['name']}');
              </script>";

        return false;
    }
}



if (isset($_POST['btnSubmit_insertSubCategories'])) {

    include('../connection.php');

    session_start();

    $cat_name = mysqli_real_escape_string($conn, $_POST['CatName']);

    $main_cat = mysqli_real_escape_string($conn, $_POST['MainCat']);

    $target_dir = "../Uploads/";

    // Upload category image
    $catImageName = handleImageUpload(
        $_FILES["CatImage"],
        $target_dir,
        "Sub_Cat"
    );

    // Upload banner image
    $bannerImageName = handleImageUpload(
        $_FILES["banner_image"],
        $target_dir,
        "Banner"
    );

    if ($catImageName && $bannerImageName) {

        $sql = "INSERT INTO `sub_categories`
        (
            `category_id`,
            `name`,
            `img`,
            `banner_image`
        )
        VALUES
        (
            '$main_cat',
            '$cat_name',
            '$catImageName',
            '$bannerImageName'
        )";

        $result = mysqli_query($conn, $sql);

        if ($result) {
header("Location: ../addSubCat.php?Massage=Sucessfully Added New Sub Category.");

        } else {

            // Delete uploaded images if DB insert fails
            if (file_exists($target_dir . $catImageName)) {
                unlink($target_dir . $catImageName);
            }

            if (file_exists($target_dir . $bannerImageName)) {
                unlink($target_dir . $bannerImageName);
            }

            echo "<script>
                    alert('Database error: Unable to insert record.');
                  </script>";
        }
    }
}


if (isset($_POST['btnSubmit_insertSliders'])) {

    include('../connection.php');
    session_start();

    $cat_name   = mysqli_real_escape_string($conn, $_POST['CatName']);
    $main_cat   = mysqli_real_escape_string($conn, $_POST['MainCat']);
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);

    $target_dir = "../Uploads/";

    // Check if image is selected
    if (!isset($_FILES['CatImage']) || $_FILES['CatImage']['error'] != 0) {
        header("Location: ../manageSliders.php?Massage=" . urlencode("Please select an image."));
        exit;
    }

    // Validate image
    $imageInfo = getimagesize($_FILES["CatImage"]["tmp_name"]);

    if ($imageInfo === false) {
        header("Location: ../manageSliders.php?Massage=" . urlencode("Invalid image file."));
        exit;
    }

    $width  = $imageInfo[0];
    $height = $imageInfo[1];

    // Required dimension check
    if ($width != 1280 || $height != 528) {
        header("Location: ../manageSliders.php?Massage=" . urlencode("Image dimension must be exactly 1280 x 528 pixels."));
        exit;
    }

    // File size check (500MB)
    if ($_FILES["CatImage"]["size"] > 500000000) {
        header("Location: ../manageSliders.php?Massage=" . urlencode("Sorry, your file is too large."));
        exit;
    }

    // Extension check
    $imageFileType = strtolower(pathinfo($_FILES["CatImage"]["name"], PATHINFO_EXTENSION));

    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($imageFileType, $allowed)) {
        header("Location: ../manageSliders.php?Massage=" . urlencode("Sorry, only JPG, JPEG, PNG, GIF & WEBP files are allowed."));
        exit;
    }

    // Generate WebP filename
    $filewithnewname = date("YmdHis") . "_Slider.webp";
    $destinationPath = $target_dir . $filewithnewname;

    // Convert to WebP
    if (convertToWebp($_FILES["CatImage"]["tmp_name"], $destinationPath, 80)) {

        $sql = "INSERT INTO sliders
                (alt_name, type, img, product_id)
                VALUES
                ('$cat_name', '$main_cat', '$filewithnewname', '$product_id')";

        $result = mysqli_query($conn, $sql);

        if ($result) {

            $monitor_sql = "INSERT INTO website_requests
                            (website_name, status, created_at, updated_at)
                            VALUES
                            ('pizzablitz', '1', NOW(), NOW())";

            $monitor_update = mysqli_query($conn, $monitor_sql);

            if ($monitor_update) {

                header("Location: ../manageSliders.php?Massage=" . urlencode("Successfully added new slider."));
                exit;

            } else {

                // Delete uploaded image if monitoring insert fails
                if (file_exists($destinationPath)) {
                    unlink($destinationPath);
                }

                header("Location: ../manageSliders.php?Massage=" . urlencode("Error updating monitoring database."));
                exit;
            }

        } else {

            // Delete uploaded image if slider insert fails
            if (file_exists($destinationPath)) {
                unlink($destinationPath);
            }

            header("Location: ../manageSliders.php?Massage=" . urlencode("Database error: " . mysqli_error($conn)));
            exit;
        }

    } else {

        header("Location: ../manageSliders.php?Massage=" . urlencode("Failed to convert image to WebP."));
        exit;
    }
}


if(isset($_POST['btnSubmit_insertProduct'])){
include('../connection.php');
  session_start();
  $addon_name = $_POST['addon_name'];
  $addon_price = $_POST['addon_price'];
  $ProName = $_POST['ProName'];
  $ProDes = $_POST['ProDes'];
  $ProCost = $_POST['ProCost'];
  $ProPrice = $_POST['ProPrice'];
  $ProQty = $_POST['ProQty'];
  $ProDiscount = $_POST['ProDiscount'];
  $MainCat = $_POST['MainCat'];
  $target_dir = "../Uploads/";
  $target_file = $target_dir . basename($_FILES["ProImage"]["name"]);
  $uploadOk = 1;
  $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
  
  if ($_FILES["CatImage"]["size"] > 500000) {
  echo "<script>alert('Sorry, your file is too large.')</script>";
    $uploadOk = 0;
  }
  
  if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
    && $imageFileType != "gif" ) {
      
      echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')</script>";
      $uploadOk = 0;
    }
    
  if ($uploadOk == 0) {
      echo "<script>alert('Sorry, your file was not uploaded.')</script>";
    } else {
      $filewithnewname =  date("Ymdis")."_Product.".$imageFileType;    
      if (move_uploaded_file($_FILES["ProImage"]["tmp_name"], $target_dir.$filewithnewname)) {
         "The file ". htmlspecialchars( basename( $_FILES["ProImage"]["name"])). " has been uploaded.";
         
        $sql = "INSERT INTO `products`(`sub_category_id`, `name`, `description`, `cost`, `price`, `discount`, `qty`,`img`) VALUES ($MainCat,'$ProName','$ProDes',$ProCost,$ProPrice,$ProDiscount,$ProQty,'$filewithnewname')";
        $result = mysqli_query($conn,$sql);
        
        $last_inserted_id = $conn->insert_id;
        if($result){
           $combined = array_combine($addon_name, $addon_price);
           
           foreach($combined as $addon_name => $addon_price) {
                $insert_addon = "INSERT INTO `add_on`(`sub_category_id`,`product_id`, `product_name`, `addon_name`, `addon_price`) VALUES ($MainCat,'$last_inserted_id','$ProName','$addon_name','$addon_price')";
                $result_addon = mysqli_query($conn,$insert_addon);
            } 
            
            header("Location:../addnewProduct.php?Massage=Sucessfully added new product.");
            
            
            
        }else{
            echo "<script>alert('Sorry, there was an error while adding product.')</script>";
        }
        
        
        
        
        
        
        // $last_id = mysqli_insert_id($conn);
        //  $sql_image = "INSERT INTO `product_images`(`product_id`, `img`) VALUES ($last_id,'$filewithnewname')";
        // $result_image = mysqli_query($conn,$sql_image);
        
        // if($result){
        //   header("Location:../addnewProduct.php?Massage=Sucessfully added new product.");
        // }
      } else {
       
        echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
      }
  }


}


// 
// 
// ZEE
// 
// 


// btnSubmit_addDealz
if(isset($_POST['btnSubmit_addDealz'])){
     include('../connection.php');
     include('../assets/config.php');
     


  
     $dealtitle = $_POST['deal_title'];
     $num_freeitems = $_POST['num_free_items'];
     $chk_box = $_POST['checkboxid'];
     $DealQty = $_POST['DealQuantity'];
     
     
     $DealName = mysqli_real_escape_string($conn,$_POST['DealName']);
     $DealDes = mysqli_real_escape_string($conn,$_POST['DealDes']);
     $DealCost = $_POST['DealCost'];
     $DealPrice = $_POST['DealPrice'];
     $DealQty = $_POST['DealQuantity'];
     
          $target_dir = "../Uploads/";
          $target_file = $target_dir . basename($_FILES["DealImage"]["name"]);
          $uploadOk = 1;
          $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
              if ($_FILES["DealImage"]["size"] > 500000000) {
                echo "<script>alert('Sorry, your file is too large.')</script>";
                $uploadOk = 0;
              } 
             if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
                    && $imageFileType != "gif" ) {
                      
                      echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')</script>";
                      $uploadOk = 0;
              }
              
                         if ($uploadOk == 0) {
                            echo "<script>alert('Sorry, your file was not uploaded.')</script>";
                        } else {
                        $filewithnewname =  date("Ymdis")."_Product.".$imageFileType;    
                  if (move_uploaded_file($_FILES["DealImage"]["tmp_name"], $target_dir.$filewithnewname)) {
                     "The file ". htmlspecialchars( basename( $_FILES["DealImage"]["name"])). " has been uploaded.";
                    //  `deal_id`
                    $sql = "INSERT INTO `deals`(`deal_name`, `deal_description`, `deal_cost`, `deal_price`, `deal_image`, `deal_items_number`) VALUES
                                        ('$DealName','$DealDes','$DealCost','$DealPrice','$filewithnewname','$DealQty')";
                    $result = mysqli_query($conn,$sql);
                    
                    $last_inserted_id2 = $conn->insert_id;
                    if($result){
                            for($i = 0 ; $i < $DealQty ; $i++ ){
                                
                                $temp = ["product_id"=>$chk_box[$i+1]];
                                
                                //echo $dealtitle[$i].'-'.$num_freeitems[$i].'-'.$i.'@'.json_encode($temp).'|';
                                
                                 $sql_insert_item = "INSERT INTO `deal_items`( `deal_id`, `di_title`, `di_num_free_items`, `deal_subdata`) VALUES
                                                            ('$last_inserted_id2','$dealtitle[$i]','$num_freeitems[$i]','". json_encode($temp) ."')";
                                 $result_item = mysqli_query($conn,$sql_insert_item);
                                
                        
                        }
                        if($result_item){
                                header("Location:../insertDeals.php?Massage=Sucessfully added new Deal.");

                        }
                        
                    }else{
                        echo "<script>alert('Sorry, there was an error while adding deal.')</script>";
                    }
            
                  } else {
                   
                    echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
                  }
              }
            
                
         
     
     
}



if(isset($_POST['btnSubmit_test'])){
    
         $dealtitle = $_POST['deal_title'];
        $num_freeitems = $_POST['num_free_items'];
        $chk_box = $_POST['checkboxid'];
        $DealQty = $_POST['DealQuantity'];
     
     
                            for($i = 0 ; $i < $DealQty ; $i++ ){
                                
                           // foreach($chk_box[$i] as $box){
                                $temp = ["product_id"=>$chk_box[$i+1]];
                                echo $dealtitle[$i].'-'.$num_freeitems[$i].'-'.$i.'@'.json_encode($temp).'|';
                            //}
                        }
}


//btnSubmit_insertDeal
if(isset($_POST['btnSubmit_insertDeal'])){
//     include('../connection.php');
    
//     $dealtitle = $_POST['deal_title'];
//     $num_freeitems = $_POST['num_free_items'];
     $chk_box = $_POST['checkboxid'];
    
    
//     $DealName = $_POST['DealName'];
//     $DealDes = $_POST['DealDes'];
//     $DealCost = $_POST['DealCost'];
//     $DealPrice = $_POST['DealPrice'];
    
       $z  = $_POST['moiz'];
     
//     $target_dir = "../Uploads/";
//     $target_file = $target_dir . basename($_FILES["DealImage"]["name"]);
//     $uploadOk = 1;
//     $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
//       if ($_FILES["DealImage"]["size"] > 500000) {
//         echo "<script>alert('Sorry, your file is too large.')</script>";
//         $uploadOk = 0;
//       } 
//          if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
//                 && $imageFileType != "gif" ) {
                  
//                   echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')</script>";
//                   $uploadOk = 0;
//                 }
                
//           if ($uploadOk == 0) {
//                 echo "<script>alert('Sorry, your file was not uploaded.')</script>";
//             } else {
//             $filewithnewname =  date("Ymdis")."_Product.".$imageFileType;    
//       if (move_uploaded_file($_FILES["DealImage"]["tmp_name"], $target_dir.$filewithnewname)) {
//          "The file ". htmlspecialchars( basename( $_FILES["DealImage"]["name"])). " has been uploaded.";
//         //  `deal_id`
//         $sql = "INSERT INTO `deals`(`deal_name`, `deal_description`, `deal_cost`, `deal_price`, `deal_image`) VALUES
//                             ('$DealName','$DealDes','$DealCost','$DealPrice','$filewithnewname')";
//         $result = mysqli_query($conn,$sql);
        
//         $last_inserted_id2 = $conn->insert_id;
//         if($result){
//         //   $combined = array_combine($deal_title, $num_freeitems);
           
//         //   foreach($combined as $deal_title => $num_free_items) {
//                 for($i = 0; $i < count($z) ; $i++){
//                 $insert_addon = "INSERT INTO `deal_items`( `deal_id`, `di_title`, `di_num_free_items`) VALUES ('$last_inserted_id2','$dealtitle[$i]','$num_freeitems[$i]')";
//                 $result_addon = mysqli_query($conn,$insert_addon);
//                 $last_inserted_id3 = $conn->insert_id;
//                     foreach($chk_box[$i] as $chk_box_val) {
//                     //echo $chk_box_val;
//                     $insert_bt = "INSERT INTO `bt_deal_items`(`di_id`, `dp_id`) VALUES ('$last_inserted_id3','$chk_box_val')";
//                     $result_bt = mysqli_query($conn,$insert_bt);
//                     }
//       //     } 
           
            
//                 }
//              if($result_bt){
//             header("Location:../addDeals.php?Massage=Sucessfully added new Deal.");
                
//             }
            
//         }else{
//             echo "<script>alert('Sorry, there was an error while adding deal.')</script>";
//         }

//       } else {
       
//         echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
//       }
//   }
      
        // for($i = 0; $i < count($z) ; $i++){
        //     echo 'ponka'.$i.'zz';
        //             $val = [];
        //             foreach ($chk_box[$i+1] as $type) {
        //                 $val = '*'.$type[0].'';
        //                 echo $val;
        //             }
                    
        //     }
        
        
        print_r ($z) ;
        print_r(' qqqq ');
        print_r ($chk_box);
        echo '</ br>';
        echo '@';
        for($a = 0 ; $a < count($z) ; $a++){
            echo $a."\r\n";
        }
    


        

}


// if(isset($_POST['btnSubmit_insertNewProductZ'])){
    
//             error_reporting(E_ALL);
// ini_set('display_errors', 1);
    
// include('../connection.php');
// include('../assets/config.php'); 

//   session_start();
// //   $addon_name = $_POST['addon_name'];
// //   $addon_price = $_POST['addon_price'];

//   $ProName = mysqli_real_escape_string($conn, $_POST['ProName']);
//   $ProDes = mysqli_real_escape_string($conn, $_POST['ProDes']);
//   $ProCost = $_POST['ProCost'];
//   $ProPrice = $_POST['ProPrice'];
//   $ProQty = $_POST['ProQty']?? 1000;
//   $ProDiscount = $_POST['ProDiscount'];
//   $MainCat = $_POST['MainCat'];
//   $addonCat = $_POST['addonCat'];
//   $typeCat = $_POST['typeCat'];
//   $dressingCat = $_POST['dressingCat'];
//   $sku_id = $_POST['sku_id'];
//   $tax = $_POST['tax'];
//   $for_deal_only = $_POST['for_deal_only'];
//   $time_id = $_POST['time_id'];
  
  
  
//   $target_dir = "../Uploads/";
//   $target_file = $target_dir . basename($_FILES["ProImage"]["name"]);
//   $uploadOk = 1;
//   $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
  
//   if ($_FILES["CatImage"]["size"] > 500000) {
//   echo "<script>alert('Sorry, your file is too large.');window.location.href='../insertNewProduct.php'</script>";
//     $uploadOk = 0;
//   }
  
//   if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
//     && $imageFileType != "gif" ) {
      
//       echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.');window.location.href='../insertNewProduct.php'</script>";
//       $uploadOk = 0;
//     }
    
//   if ($uploadOk == 0) {
//       echo "<script>alert('Sorry, your file was not uploaded.');window.location.href='../insertNewProduct.php'</script>";
//     } else {
//       $filewithnewname =  date("Ymdis")."_Product.".$imageFileType;    
//       if (move_uploaded_file($_FILES["ProImage"]["tmp_name"], $target_dir.$filewithnewname)) {
//          "The file ". htmlspecialchars( basename( $_FILES["ProImage"]["name"])). " has been uploaded.";
         
         
//         $sql = "INSERT INTO `products`(`addon_id`,`type_id`,`dressing_id`, `sub_category_id`,`name`, `sku_id`, `description`, `cost`, `price`, `discount`, `qty`,`img`, `tax`, `for_deal_only`,`time_id`) VALUES ('$addonCat','$typeCat','$dressingCat','$MainCat','$ProName','$sku_id','$ProDes','$ProCost','$ProPrice','$ProDiscount','$ProQty','$filewithnewname', '$tax', '$for_deal_only', '$time_id')";
                                        
//         $result = mysqli_query($conn,$sql);
//             if($result){
//                  $monitor_sql = "INSERT INTO `website_requests` (`website_name`, `status`, `created_at`, `updated_at`) 
//                                 VALUES ('pizzablitz', '1' ,NOW(),NOW())";
//                 $monitor_update = mysqli_query($conn, $monitor_sql);
        
//                 if ($monitor_update) {
//                         header("Location:../insertNewProduct.php?Massage=Sucessfully added new product.");
//                 } else {
//                      header("Location:../insertNewProduct.php?Massage=Sorry, there was an error while adding product.");
//                 }
                
//             }
       
//       } else {
       
//         echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
//       }
//   }


// }


if(isset($_POST['btnSubmit_insertNewProductZ'])){

    // error_reporting(E_ALL);
    // ini_set('display_errors', 1);

    include('../connection.php');
    include('../assets/config.php');

    session_start();

    $ProName = mysqli_real_escape_string($conn, $_POST['ProName']);
    $ProDes = mysqli_real_escape_string($conn, $_POST['ProDes']);
    $ProCost = $_POST['ProCost'];
    $ProPrice = $_POST['ProPrice'];
    $ProQty = $_POST['ProQty'] ?? 1000;
    $ProDiscount = $_POST['ProDiscount'];
    $MainCat = $_POST['MainCat'];
    $addonCat = $_POST['addonCat'];
    $typeCat = $_POST['typeCat'];
    $dressingCat = $_POST['dressingCat'];
    $sku_id = $_POST['sku_id'];
    $tax = $_POST['tax'];
    $for_deal_only = $_POST['for_deal_only'];
    $time_id = $_POST['time_id'];
    $free_addon_limit = $_POST['free_addon_limit'];

    $target_dir = "../Uploads/";

    // Check image exists
    if (!isset($_FILES["ProImage"]) || $_FILES["ProImage"]["error"] != 0) {

        echo "<script>
                alert('Please select an image.');
                window.location.href='../insertNewProduct.php';
              </script>";
        exit;
    }

    $originalFileName = basename($_FILES["ProImage"]["name"]);

    $imageFileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    // Validate size
    if ($_FILES["ProImage"]["size"] > 5000000) {

        echo "<script>
                alert('Sorry, your file is too large.');
                window.location.href='../insertNewProduct.php';
              </script>";
        exit;
    }

    // Validate extension
    if (!in_array($imageFileType, $allowedTypes)) {

        echo "<script>
                alert('Only JPG, JPEG, PNG, GIF & WEBP files are allowed.');
                window.location.href='../insertNewProduct.php';
              </script>";
        exit;
    }

    // Generate WEBP file name
    $cleanProductName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $ProName);

    $filewithnewname = date("YmdHis") . "_" . $cleanProductName . ".webp";

    $destination = $target_dir . $filewithnewname;

    $tmpFile = $_FILES["ProImage"]["tmp_name"];

    // Convert image to WEBP
    if (convertToWebp($tmpFile, $destination, 80)) {

        $sql = "INSERT INTO `products`
        (
            `addon_id`,
            `type_id`,
            `dressing_id`,
            `sub_category_id`,
            `name`,
            `sku_id`,
            `description`,
            `cost`,
            `price`,
            `discount`,
            `qty`,
            `img`,
            `tax`,
            `for_deal_only`,
            `time_id`,
            `free_addon_limit`
        )
        VALUES
        (
            '$addonCat',
            '$typeCat',
            '$dressingCat',
            '$MainCat',
            '$ProName',
            '$sku_id',
            '$ProDes',
            '$ProCost',
            '$ProPrice',
            '$ProDiscount',
            '$ProQty',
            '$filewithnewname',
            '$tax',
            '$for_deal_only',
            '$time_id',
            '$free_addon_limit'
        )";

        $result = mysqli_query($conn, $sql);

        if ($result) {

            $monitor_sql = "INSERT INTO `website_requests`
            (
                `website_name`,
                `status`,
                `created_at`,
                `updated_at`
            )
            VALUES
            (
                'pizzablitz',
                '1',
                NOW(),
                NOW()
            )";

            $monitor_update = mysqli_query($conn, $monitor_sql);

            if ($monitor_update) {

header("Location:../insertNewProduct.php?Massage=Sucessfully added new product.");

            } else {

                header("Location:../insertNewProduct.php?Massage=Product added but monitor update failed.");
            }

        } else {

            // Delete uploaded image if DB insert fails
            if (file_exists($destination)) {
                unlink($destination);
            }

            echo "<script>
                    alert('Database insert failed.');
                    window.location.href='../insertNewProduct.php';
                  </script>";
        }

    } else {

        echo "<script>
                alert('Failed to convert image to WEBP.');
                window.location.href='../insertNewProduct.php';
              </script>";
    }
}


if(isset($_POST['btnSubmit_insertMoreAddon'])){
include('../connection.php');
  session_start();
   $addon_name = $_POST['addon_name'];
  $addon_price = $_POST['addon_price'];
   $addon_id = $_POST['addon_id'];
  
     
        
          $combined = array_combine($addon_name, $addon_price);
           
          foreach($combined as $addon_name => $addon_price) {
              echo  $insert_addon = "INSERT INTO `addon_sublist`(`ao_id`, `as_name`, `as_price`) VALUES ('$addon_id','$addon_name','$addon_price')";
                $result_addon = mysqli_query($conn,$insert_addon);
            } 
            
           
            
            if($result_addon){
                 header("Location:../update_addons.php?id='$addon_id'&Massage=Sucessfully updated Addon.");
            }else{
            echo "<script>alert('Sorry, there was an error while adding addon.')</script>";
            }
            
            
       
       

}

// for addon_type



if (isset($_POST['btnSubmit_insertMoreAddonType'])) {
    include('../connection.php');
    session_start();

    $addon_names = $_POST['addon_name'] ?? [];
    $addon_prices = $_POST['addon_price'] ?? [];
    $addon_id = $_POST['addon_id'] ?? null;

        $get_type_sql = "SELECT * FROM types_list WHERE type_id = '$addon_id'";
        $exec_type = mysqli_query($conn, $get_type_sql);
        $type_data = mysqli_fetch_assoc($exec_type);

        if (!$type_data) {
            echo "<script>alert('Invalid Type ID.'); window.location.href='../update_types.php';</script>";
            exit();
        }

        $type_title = mysqli_real_escape_string($conn, $type_data['type_title']);
        $type_title_user = mysqli_real_escape_string($conn, $type_data['type_title_user']);

        foreach ($addon_names as $index => $add_name) {
            $price = $addon_prices[$index];

            // Escape each value
            $add_name_safe = mysqli_real_escape_string($conn, $add_name);
            $price_safe = mysqli_real_escape_string($conn, $price);

            $insert_addontype = "INSERT INTO `types_sublist`(`type_id`, `ts_name`, `price`, `type_title`, `type_title_user`) 
                                 VALUES ('$addon_id', '$add_name_safe', '$price_safe', '$type_title', '$type_title_user')";
            $result_addon = mysqli_query($conn, $insert_addontype);

            if (!$result_addon) {
                echo "<script>alert('Error while inserting: " . mysqli_error($conn) . "'); 
                      window.location.href='../update_types.php?id=$addon_id';</script>";
                exit();
            }
        }
        header("Location: ../update_types.php?id=$addon_id&Massage=Successfully updated Type.");

  
}




// end addon_type




// for addon_dressing


if (isset($_POST['btnSubmit_insertMoreAddonDressing'])) {
//     error_reporting(E_ALL);
// ini_set('display_errors', 1);
    include('../connection.php');
    session_start();

    $addon_name = $_POST['addon_name'];
    $addon_price = $_POST['addon_price'];
    $addon_id = $_POST['addon_id'];
    
    

    // Fetch dressing details once
    $sql = "SELECT * FROM `dressing_list` WHERE `dressing_id`= '$addon_id'";
    $exec = mysqli_query($conn, $sql);

    if (mysqli_num_rows($exec) > 0) {
        $data = mysqli_fetch_assoc($exec);
        
        $combined = array_combine($addon_name, $addon_price);
        
        $dressing_title = $data['dressing_title'];
        $dressing_title_user = $data['dressing_title_user'];

       foreach ($combined as  $addon_name => $addon_price) {
    $addtype_name_safe = mysqli_real_escape_string($conn, $addon_name);
    $dressing_title_safe = mysqli_real_escape_string($conn, $dressing_title);
    $dressing_title_user_safe = mysqli_real_escape_string($conn, $dressing_title_user);

    $insert_addontype = "INSERT INTO `dressing_sublist`(`dressing_id`, `dressing_title`, `dressing_title_user`, `dressing_name`, `price`) 
        VALUES ('$addon_id', '$dressing_title_safe', '$dressing_title_user_safe', '$addtype_name_safe', '$addon_price')";
    
    $result_addon = mysqli_query($conn, $insert_addontype);
}

        if ($result_addon) {
            header("Location: ../update_dressing.php?id=$addon_id&Massage=Sucessfully updated Dressing.");
            exit();
        } else {
            echo "<script>alert('Sorry, there was an error while adding addon.'); window.location.href='../update_dressing.php?id=$addon_id';</script>";
        }
    } else {
        echo "<script>alert('Invalid dressing ID.'); window.location.href='../update_dressing.php';</script>";
    }
}




if (isset($_POST['btnSubmit_insertAddon'])) {
    include('../connection.php');
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $addon_name = isset($_POST['addon_name']) ? $_POST['addon_name'] : array();$addon_price = isset($_POST['addon_price']) ?$_POST['addon_price'] : array();
    
    $addon_title = isset($_POST['addon_title']) ? mysqli_real_escape_string($conn,$_POST['addon_title']) : '';
    $frontend_addon_title = isset($_POST['frontend_addon_title']) ? mysqli_real_escape_string($conn,$_POST['frontend_addon_title']) : '';

    if (!empty($addon_title)) {$insert_main_sql = "INSERT INTO `addon_list` (`ao_title`) VALUES ('$addon_title')";
        $result = mysqli_query($conn,$insert_main_sql);

        if ($result) {
            $last_inserted_id = mysqli_insert_id($conn);

            if (!empty($addon_name) && is_array($addon_name)) {
                foreach ($addon_name as$key => $val) {$sub_name = mysqli_real_escape_string($conn,$val);
                    $sub_price = mysqli_real_escape_string($conn, $addon_price[$key]);

                    $insert_addon = "INSERT INTO `addon_sublist` (`ao_id`, `ao_title`, `as_name`, `as_price`) 
                                     VALUES ('$last_inserted_id', '$frontend_addon_title', '$sub_name', '$sub_price')";
                    mysqli_query($conn,$insert_addon);
                }
            }

            header("Location: ../addAddons.php?Massage=Sucessfully added new Addon.");
            exit();
        } else {
            echo "<script>alert('Error adding addon: " . mysqli_error($conn) . "')</script>";
        }
    } else {
        echo "<script>alert('Please insert addon title.'); window.history.back();</script>";
        exit();
    }
}

// add variations

// if(isset($_POST['btnSubmit_Variation']))
// {
//       include('../connection.php');
      
//     //   $myarray = array();
      
//       session_start();
//       $pro_id = $_POST['pro_id'];
//       $var_sub_title = $_POST['var_sub_title'];
//       $var_title =  mysqli_real_escape_string($conn,$_POST['var_title']);
      
//     //   print_r($pro_id);
//     //   die();
//     //   array_push($myarray,$pro_id);
//       if(in_array(0 ,$pro_id ))
//       {
//           ?>
//           <script>alert("Please Change Your Product");
//           window.location.href="../addVariation.php";
//           </script>
//           <?php
//       }
//       else
//       {
  
//             $sql = "INSERT INTO `variation`(`title`) VALUES ('$var_title')";
//             $result = mysqli_query($conn,$sql);
            
//             $last_inserted_id = $conn->insert_id;
//             if($result)
//             {
//               $combined = array_combine($pro_id, $var_sub_title);
               
//               foreach($combined as $pro_id => $var_sub_title) {
//                   $var_sub_TILTLE =  mysqli_real_escape_string($conn,$var_sub_title);
//                     $insert_var = "INSERT INTO `variation_with_product`(`product_id`, `sub_title`, `var_id`) VALUES ('$pro_id','$var_sub_TILTLE','$last_inserted_id')";
//                     $result_var = mysqli_query($conn,$insert_var);
//                 } 
                
//                 header("Location:../addVariation.php?Massage=Sucessfully added new Variation.");
                
                
                
//             }
//             else
//             {
//                 echo "<script>alert('Sorry, there was an error while adding addon.')</script>";
//             }
            
      
        
//       }

// }




if(isset($_POST['btnSubmit_Variation']))
{
    include('../connection.php');
    session_start();

    $pro_id        = $_POST['pro_id'];
    $var_sub_title = $_POST['var_sub_title'];
    $is_primary    = $_POST['is_primary']; // Array mapping index wise values
    
    // Parent title check
    $parent_title  = isset($_POST['parent_title']) ? $_POST['parent_title'] : [];

    $var_title = mysqli_real_escape_string($conn, $_POST['var_title']);

    if(in_array(0, $pro_id) || empty($pro_id))
    {
        ?>
        <script>
            alert("Please Select Valid Products");
            window.location.href="../addVariation.php";
        </script>
        <?php
    }
    else
    {
        $sql = "INSERT INTO `variation`(`title`) VALUES ('$var_title')";
        $result = mysqli_query($conn, $sql);
        $last_inserted_id = $conn->insert_id;

        if($result)
        {
            for($i = 0; $i < count($pro_id); $i++)
            {
                $product_id = mysqli_real_escape_string($conn, $pro_id[$i]);
                $sub_title  = mysqli_real_escape_string($conn, $var_sub_title[$i]);
                
                // Primary radio button check
                $primary    = isset($is_primary[$i]) ? mysqli_real_escape_string($conn, $is_primary[$i]) : 0;
                
                // Parent title check
                $p_title    = isset($parent_title[$i]) ? mysqli_real_escape_string($conn, $parent_title[$i]) : $var_title;

                $insert_var = "
                    INSERT INTO `variation_with_product` (`product_id`, `sub_title`, `var_id`, `is_primary`, `parent_title`) 
                    VALUES ('$product_id', '$sub_title', '$last_inserted_id', '$primary', '$p_title')
                ";

                $result_var = mysqli_query($conn, $insert_var);
            }

            header("Location:../addVariation.php?Massage=" . urlencode("Sucessfully added new Variation."));
            exit();
        }
        else
        {
            echo "<script>alert('Sorry, there was an error while adding variation.'); window.location.href='../addVariation.php';</script>";
        }
    }
}

// end variation



if (isset($_POST['btnSubmit_insertType'])) {
    include('../connection.php');
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // 1. Inputs Sanitize kijiye (Correct string fetching)
    $type_title = isset($_POST['type_title']) ? mysqli_real_escape_string($conn, trim($_POST['type_title'])) : '';$type_title_user_input = isset($_POST['type_title_user']) ? trim($_POST['type_title_user']) : '';
    $type_title_user = !empty($type_title_user_input) 
                        ? mysqli_real_escape_string($conn,$type_title_user_input) 
                        : $type_title;

    $add_type =$_POST['add_type'] ?? array();
    $add_price =$_POST['add_price'] ?? array();

    if (!empty($type_title)) {
        // 2. DEFINE MAIN QUERY (Fixes Argument #2 cannot be empty error)
        $sql_main = "INSERT INTO `types_list` (`type_title`, `type_title_user`) VALUES ('$type_title', '$type_title_user')";
        $result_main = mysqli_query($conn,$sql_main);

        if ($result_main) {
            $last_inserted_id = mysqli_insert_id($conn);

            // 3. Loop over dynamic sublist options
            if (!empty($add_type) && is_array($add_type)) {
                foreach ($add_type as$index => $at) {$add_TYPE_NAME = mysqli_real_escape_string($conn, trim($at));
                    
                    // Skip blank options
                    if ($add_TYPE_NAME === '') {
                        continue;
                    }

                    // Sanitize price input
                    $raw_price = $add_price[$index] ?? 0;
                    $price = (is_numeric($raw_price) &&$raw_price !== '') 
                             ? mysqli_real_escape_string($conn, trim($raw_price)) 
                             : '0.00';

                    // DEFINE SUBLIST QUERY
                    $sql_sub = "INSERT INTO `types_sublist` (`type_id`, `type_title`, `type_title_user`, `ts_name`, `price`) 
                                VALUES ('$last_inserted_id', '$type_title', '$type_title_user', '$add_TYPE_NAME', '$price')";

                    mysqli_query($conn,$sql_sub);
                }
            }

            header("Location: ../addTypes.php?Massage=Sucessfully added new Type.");
            exit();

        } else {
            echo "<script>alert('Error while adding type: " . addslashes(mysqli_error($conn)) . "'); window.history.back();</script>";
            exit();
        }
    } else {
        echo "<script>alert('Please insert type title.'); window.history.back();</script>";
        exit();
    }
}


//btnSubmit_insertDressing


if (isset($_POST['btnSubmit_insertDressing'])) {
    include('../connection.php');
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $type_title = isset($_POST['dressing_title']) ? mysqli_real_escape_string($conn, trim($_POST['dressing_title'])) : '';
    $type_title_user = isset($_POST['dressing_title_user']) ? mysqli_real_escape_string($conn, trim($_POST['dressing_title_user'])) : '';
    
    $add_type = isset($_POST['add_dressing']) ? $_POST['add_dressing'] : array();$add_price = isset($_POST['add_price']) ?$_POST['add_price'] : array();

    if (!empty($type_title)) {
        // Query ka naam unique rakha hai taake kisi aur variable se conflict na ho
        $dressing_main_query = "INSERT INTO `dressing_list` (`dressing_title`, `dressing_title_user`) VALUES ('$type_title', '$type_title_user')";
        $result = mysqli_query($conn,$dressing_main_query);

        if ($result) {
            $last_inserted_id = mysqli_insert_id($conn);

            if (!empty($add_type) && is_array($add_type)) {
                foreach ($add_type as$index => $at) {$dressing_NAME = mysqli_real_escape_string($conn, trim($at));
                    $price = isset($add_price[$index]) ? mysqli_real_escape_string($conn, trim($add_price[$index])) : '0.00';

                    $insert_types = "INSERT INTO `dressing_sublist` (`dressing_id`, `dressing_title`, `dressing_title_user`, `dressing_name`, `price`) 
                                     VALUES ('$last_inserted_id', '$type_title', '$type_title_user', '$dressing_NAME', '$price')";
                    mysqli_query($conn,$insert_types);
                }
            }

            header("Location: ../addDressing.php?Massage=Sucessfully added new Dressing.");
            exit();
        } else {
            echo "<script>alert('Error: " . mysqli_error($conn) . "'); window.history.back();</script>";
            exit();
        }
    } else {
        echo "<script>alert('Please insert Dressing title.'); window.history.back();</script>";
        exit();
    }
}


// 
// 
// ZEE
// 
// 





if(isset($_POST['btnSubmit_insertuser'])){
include('../connection.php');
  session_start();
  $name = $_POST['name'];
  $email = strtolower($_POST['email']);
  $phone = $_POST['phone'];
  $password = md5('demo1234');
  
  $target_dir = "../Uploads/";
  $target_file = $target_dir . basename($_FILES["img"]["name"]);
  $uploadOk = 1;
  $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
  

  
      $filewithnewname =  date("Ymdis")."_Product.".$imageFileType;    
      if (move_uploaded_file($_FILES["img"]["tmp_name"], $target_dir.$filewithnewname)) {
         "The file ". htmlspecialchars( basename( $_FILES["img"]["name"])). " has been uploaded.";
         
         $sql = "INSERT INTO `users`(`role_id`,`name`, `email`, `phone`,`profilepic`,`sbscription_status`,`password`) VALUES (2,'$name','$email','$phone','$filewithnewname',0,'$password')";
        $result = mysqli_query($conn,$sql);
        // $last_id = mysqli_insert_id($conn);
        //  $sql_image = "INSERT INTO `product_images`(`product_id`, `img`) VALUES ($last_id,'$filewithnewname')";
        // $result_image = mysqli_query($conn,$sql_image);
        
        if($result){
          header("Location:../addriders.php?Massage=Sucessfully added new rider.");
        }
      } else {
       
        echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
      }
  


}




if(isset($_POST['updatePoints'])){
    $Type = $_POST['Type'];
    $user_id = $_POST['user_id'];
    $old_amount = $_POST['old_qty'];
    $newamount = $_POST['newqty'];
    $newzzz = $_POST['newqty'];
    if($Type == "add"){
       $newamount = $newamount + $old_amount;
       include('../connection.php');
       $t=time();
       $transation = $t.$user_id.$newamount;
         $sql = "UPDATE `users` SET `amount` = $newamount  WHERE `id` =$user_id";
        $update = mysqli_query($conn,$sql);
        if($update){
            
        $sqltaskMembersx = "SELECT `notification_token` FROM `users` WHERE `id` = '$user_id' ";
        $taskMembersx = mysqli_query($conn,$sqltaskMembersx);
        $playerIdx = [];
        $subject = '';
        $newstatus = '';
        
        while($row = mysqli_fetch_array($taskMembersx)){
        	     
                 array_push($playerIdx, $row['notification_token']);
                
            }
            
         
             
                    $order_content = 'TID : '.$transation.' Your wallet has been credited with €'  .$newzzz. '. Your new balance is €' .$newamount.'.';
                     $conntentx = array(
                    "en" => $order_content
                    );

               
                    $insert_noti_details = "INSERT INTO `notification`( `user_id`, `content`, `purpose`) VALUES ('$user_id','$order_content','transaction')";
                    $execute_insert_noti = mysqli_query($conn,$insert_noti_details);
                    
                    
                
                        
                $fields = array(
                     'app_id' => $ONE_SIGNAL_APP_ID,
                     'include_player_ids' => $playerIdx,
                    'data' => array("foo" => "NewMassage","Id" => $taskid),
                    'large_icon' =>"ic_launcher_round.png",
                    'contents' => $conntentx
                );

                $fields = json_encode($fields);
               

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8',
                                                               "Authorization: Basic $ONE_SIGNAL_AUTH_KEY"));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
                curl_setopt($ch, CURLOPT_HEADER, FALSE);
                curl_setopt($ch, CURLOPT_POST, TRUE);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);    

                 $response = curl_exec($ch);
                curl_close($ch);
            
            
            
            
            
             $sqladd = "INSERT INTO `tbl_transaction`(`user_id`, `transaction_id`, `amount`, `old_amount`, `type`, `message`) VALUES ($user_id,$transation,$newamount,$newzzz,'credit','Credited by admin')";
             $add = mysqli_query($conn,$sqladd);
             if($add){
                 header("Location:../managePoints.php?Massage=Sucessfully updated amount."); 
             }
            
        }
        
        
    }else if($Type == "sub"){
      if($old_amount >= $newamount){
       $newamount = $old_amount - $newamount;
       include('../connection.php');
       $t=time();
       $transation = $t.$user_id.$newamount;
         $sql = "UPDATE `users` SET `amount` = $newamount  WHERE `id` =$user_id";
        $update = mysqli_query($conn,$sql);
        if($update){
            
                  
        $sqltaskMembersx = "SELECT `notification_token` FROM `users` WHERE `id` = '$user_id' ";
        $taskMembersx = mysqli_query($conn,$sqltaskMembersx);
        $playerIdx = [];
        $subject = '';
        $newstatus = '';
        
        while($row = mysqli_fetch_array($taskMembersx)){
        	     
                 array_push($playerIdx, $row['notification_token']);
                
            }
            
         
             
                    $order_content = 'TID : '.$transation.' Your wallet has been debited with €'  .$newzzz. '. Your new balance is €' .$newamount.'.';
                     $conntentx = array(
                    "en" => $order_content
                    );

               
                    $insert_noti_details = "INSERT INTO `notification`( `user_id`, `content`, `purpose`) VALUES ('$user_id','$order_content','transaction')";
                    $execute_insert_noti = mysqli_query($conn,$insert_noti_details);
                    
                

                    
                $fields = array(
                       'app_id' => $ONE_SIGNAL_APP_ID,
                     'include_player_ids' => $playerIdx,
                    'data' => array("foo" => "NewMassage","Id" => $taskid),
                    'large_icon' =>"ic_launcher_round.png",
                    'contents' => $conntentx
                );

                $fields = json_encode($fields);
               

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
     curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8',
                                                               "Authorization: Basic $ONE_SIGNAL_AUTH_KEY"));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
                curl_setopt($ch, CURLOPT_HEADER, FALSE);
                curl_setopt($ch, CURLOPT_POST, TRUE);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);    

                 $response = curl_exec($ch);
                curl_close($ch);

            
            
            
              $sqladd = "INSERT INTO `tbl_transaction`(`user_id`, `transaction_id`, `amount`, `old_amount` ,`type`, `message`) VALUES ($user_id,$transation,$newamount,$newzzz,'debit','Debited by admin')";
             $add = mysqli_query($conn,$sqladd);
             if($add){
                 header("Location:../managePoints.php?Massage=Sucessfully updated amount."); 
             }
            
        }
        
    }else{
        header("Location:../managePoints.php?Massage=Do not have this much balance."); 
    }
        
    }
    
}


if(isset($_POST['btnSubmit_insertFeaturedProduct'])){
include('../connection.php');
  session_start();
  $ProName = $_POST['ProName'];
  $ProDes = $_POST['ProDes'];
  $ProCost = $_POST['ProCost'];
  $ProPrice = $_POST['ProPrice'];
  $ProQty = $_POST['ProQty'];
  $ProDiscount = $_POST['ProDiscount'];
  $MainCat = $_POST['MainCat'];
  $target_dir = "../Uploads/";
  $target_file = $target_dir . basename($_FILES["ProImage"]["name"]);
  $uploadOk = 1;
  $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
  
  if ($_FILES["CatImage"]["size"] > 500000) {
  echo "<script>alert('Sorry, your file is too large.')</script>";
    $uploadOk = 0;
  }
  
  if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
    && $imageFileType != "gif" ) {
      
      echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')</script>";
      $uploadOk = 0;
    }
    
  if ($uploadOk == 0) {
      echo "<script>alert('Sorry, your file was not uploaded.')</script>";
    } else {
      $filewithnewname =  date("Ymdis")."_Product.".$imageFileType;    
      if (move_uploaded_file($_FILES["ProImage"]["tmp_name"], $target_dir.$filewithnewname)) {
         "The file ". htmlspecialchars( basename( $_FILES["ProImage"]["name"])). " has been uploaded.";
         
         $sql = "INSERT INTO `featured_products`( `name`, `description`, `cost`, `price`, `discount`, `qty`,`img`) VALUES ('$ProName','$ProDes',$ProCost,$ProPrice,$ProDiscount,$ProQty,'$filewithnewname')";
        $result = mysqli_query($conn,$sql);
        // $last_id = mysqli_insert_id($conn);
        //  $sql_image = "INSERT INTO `product_images`(`product_id`, `img`) VALUES ($last_id,'$filewithnewname')";
        // $result_image = mysqli_query($conn,$sql_image);
        
        if($result){
          header("Location:../addfeatured.php?Massage=Sucessfully added new product.");
        }
      } else {
       
        echo "<script>alert('Sorry, there was an error uploading your file.')</script>";
      }
  }


}

if (isset($_POST['btnSubmit_Action'])) {
//             error_reporting(E_ALL);
// ini_set('display_errors', 1);
    $status = $_POST['Action'];
    $order_id = $_POST['order_id'];
    include('../connection.php');
include_once BASE_DIRECTORY . 'connection.php';

    if ($status == 'shipped') {
        $sql = "UPDATE `orders_zee` SET `status` = '$status' WHERE `id` = $order_id";
    } elseif ($status == 'pending') {
        date_default_timezone_set('Europe/Berlin');
        $minutes_to_add = 45;
        $time = new DateTime();
        $time->add(new DateInterval('PT' . $minutes_to_add . 'M'));
        $datetime = $time->format('Y-m-d g:i A');
        $sql = "UPDATE `orders_zee` SET `status` = '$status', `delivered_at` = '$datetime' WHERE `id` = $order_id";
        $update = mysqli_query($conn, $sql);
        
        
        
           $get_user_query = "SELECT user_id, user_name, user_email, user_phone FROM orders_zee WHERE id = '$order_id'";
        $result_user = mysqli_query($conn, $get_user_query);
        $row_user = mysqli_fetch_assoc($result_user);
        
        if ($row_user) {
            $user_id = $row_user['user_id'];
        
            $get_email_query = "SELECT email, name FROM users WHERE id = '$user_id'";
            $result_email = mysqli_query($conn, $get_email_query);
            $row_email = mysqli_fetch_assoc($result_email);
        
            $email = $row_email['email'] ?? $row_user['user_email'];
            $name = $row_email['name'] ?? $row_user['user_name'];
                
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
                        $mail->addAddress($email); 
                    
                        $mail->isHTML(true);
                        
                        
                        $mail->Subject = "Your Order Has Been Accepted";
                        $mail->Body = orderAcceptedEmailTemplate($APP_NAME,$name,$order_id,$BASE_URL,$LANG);
                    
                        $mail->send();
                
                } catch (Exception $e) {
                    $data = [
                        "status" => false,
                        "Response_code" => 500,
                        "Message" => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"
                    ];
                    echo json_encode($data);
                }

            
        }
        
    }elseif($status == 'delivered'){
    
            $checkcashback = "SELECT * FROM cash_back WHERE status = 1";
            $execute = mysqli_query($conn, $checkcashback);
            $row = mysqli_fetch_assoc($execute);
            
            if ($row) { // Check if cashback is active
                $cashback_percentage = $row['cashback_percenatge'];
            
                // Check if cashback_status is already 1
                $check_order_status = "SELECT `cashback_status` FROM `orders_zee` WHERE `id` = '$order_id'";
                $execute_status = mysqli_query($conn, $check_order_status);
                $order_status_row = mysqli_fetch_assoc($execute_status);
            
               if ($order_status_row['cashback_status'] == 1) {
                $sql = "UPDATE `orders_zee` SET `status` = '$status' WHERE `id` = $order_id";
                $update = mysqli_query($conn, $sql);
                    // Cashback already given, no need to proceed
                    header("Location: ../order_details.php?order_id=$order_id");
                    exit;
                }
                // Update order status and set cashback_status to 1
                $sql = "UPDATE `orders_zee` SET `status` = '$status', `cashback_status` = 1 WHERE `id` = $order_id";
                $update = mysqli_query($conn, $sql);
            
                if ($update) {
                    // Fetch order total price
                    $order_details = "SELECT order_total_price FROM orders_zee WHERE `id` = '$order_id'";
                    $execute_order = mysqli_query($conn, $order_details);
                    $order_row = mysqli_fetch_assoc($execute_order);
                    $total_order_amount = $order_row['order_total_price'];
            
                    // Calculate cashback amount
                    $cashback_amount = $total_order_amount * ($cashback_percentage / 100);
            
                    // Fetch user ID
                     $sql_user = "SELECT `user_id`, `user_name`, `user_email`, `user_phone` FROM `orders_zee` WHERE `id` = '$order_id'";
                    $execute_user = mysqli_query($conn, $sql_user);
                    $row_user = mysqli_fetch_assoc($execute_user);
                    $user_id = $row_user['user_id'];
            
                    // Add cashback to user wallet
                    $sqlUpdated = "UPDATE `users` SET `amount` = `amount` + $cashback_amount WHERE `id` = '$user_id'";
                    $amount_added = mysqli_query($conn, $sqlUpdated);
            
                    // Insert transaction record
                    if ($amount_added) {
                        $transaction_message = $cashback_amount . ' Cashback erhalten für (Bestell-ID: ' . $order_id . ')';
                        $english_message = $cashback_amount . ' Receive cashback for (order ID: ' . $order_id . ')';
       
                        $transaction_id = rand(100000, 999999);
            
                        $sql = "INSERT INTO `tbl_transaction`(`user_id`, `transaction_id`, `amount`, `type`, `message`, `english_message`) 
                                VALUES ('$user_id','$transaction_id','$cashback_amount','credit','$transaction_message', '$english_message')";
                        $ex_sql = mysqli_query($conn, $sql);
                    }
            
                    // Fetch user's notification token
                    $sql_get_user_token = "SELECT `notification_token` FROM `users` WHERE `id` = '$user_id'";
                    $result = mysqli_query($conn, $sql_get_user_token);
                    $row = mysqli_fetch_assoc($result);
                    $token = $row['notification_token'];
                    
                }
            }
            
              $sql = "UPDATE `orders_zee` SET `status` = '$status' WHERE `id` = $order_id";
                $update = mysqli_query($conn, $sql);

                
         $conntent = [
                "en" => "Sie haben eine Gutschrift von €$cashback_amount in Ihrer Brieftasche als Cashback für die Bestellung (ID: $order_id) erhalten."
            ];

            $fields = [
                        'app_id' => $ONE_SIGNAL_APP_ID,
                        'include_player_ids' => [$token], 
                        'data' => ["foo" => "NewMessage"],
                        'large_icon' => "ic_launcher_round.png",
                        'contents' => $conntent
                    ];
                    
            $fields = json_encode($fields);
                    
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json; charset=utf-8',
             "Authorization: Basic $ONE_SIGNAL_AUTH_KEY"
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
            curl_setopt($ch, CURLOPT_HEADER, FALSE);
            curl_setopt($ch, CURLOPT_POST, TRUE);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
                    
            $response = curl_exec($ch);
            curl_close($ch);
            
            
            $insert_noti_details = "INSERT INTO `notification` (`user_id`, `content`, `purpose`) VALUES ('$user_id', '$conntent', 'order')";
            mysqli_query($conn, $insert_noti_details);
            
            
            
                            
            $get_user_query = "SELECT user_id, user_name, user_email, user_phone FROM orders_zee WHERE id = '$order_id'";
            $result_user = mysqli_query($conn, $get_user_query);
            $row_user = mysqli_fetch_assoc($result_user);
            
            
            $user_id = $row_user['user_id'];
            
            // Fetch email and name of user from users table
            $get_email_query = "SELECT email, name FROM users WHERE id = '$user_id'";
            $result_email = mysqli_query($conn, $get_email_query);
            $row_email = mysqli_fetch_assoc($result_email);
            
                
            $email = $row_email['email'] ?? $row_user['user_email'];
            $name = $row_email['name'] ?? $row_user['user_name'];
                    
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
                            $mail->addAddress($email); 
                        
                            $mail->isHTML(true);
                            $mail->Subject = "Your Order Has Been Delivered";
                            $mail->Body = orderDeliveredEmailTemplate($APP_NAME,$name,$order_id,$BASE_URL,$LANG);
                            $mail->send();
    
                } catch (Exception $e) {
                            $data = [
                                "status" => false,
                                "Response_code" => 500,
                                "Message" => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"
                            ];
                            echo json_encode($data);
                }

                
            
            
    }else{
        $sql = "UPDATE `orders_zee` SET `status` = '$status' WHERE `id` = $order_id";
        $update = mysqli_query($conn, $sql);
    }

    $sql_get_user_id = "SELECT `user_id` FROM `orders_zee` WHERE `id` = '$order_id'";
    $execute_get_user_id = mysqli_query($conn, $sql_get_user_id);
    $user_data = mysqli_fetch_assoc($execute_get_user_id);
    $get_user_id = $user_data['user_id'];

    if ($get_user_id) {
        $sqltaskMembersx = "SELECT `notification_token` FROM `users` WHERE `id` = '$get_user_id'";
        $taskMembersx = mysqli_query($conn, $sqltaskMembersx);
        $playerIdx = [];
        while ($row = mysqli_fetch_assoc($taskMembersx)) {
            array_push($playerIdx, $row['notification_token']);
        }

     $order_content = match ($status) {
    'pending' => [
        'de' => "Ihre Bestellung Nr: $order_id wurde angenommen. Die voraussichtliche Lieferzeit ist $datetime.",
        'en' => "Your order no: $order_id has been accepted. The estimated delivery time is $datetime."
    ],
    'shipped' => [
        'de' => "Ihre Bestellung Nr: $order_id wurde versandt.",
        'en' => "Your order no: $order_id has been shipped."
    ],
    default => [
        'de' => "Ihre Bestellung Nr: $order_id ist jetzt $status.",
        'en' => "Your order no: $order_id is now $status."
    ]
};

// Escape values for safe SQL insertion
        $de_content = mysqli_real_escape_string($conn, $order_content['de']);
        $en_content = mysqli_real_escape_string($conn, $order_content['en']);

        $insert_noti_details = "INSERT INTO `notification` (`user_id`, `content`, `german_content`,`purpose`) VALUES ('$get_user_id', '$en_content', '$de_content', 'order')";
        mysqli_query($conn, $insert_noti_details);

        $fields = json_encode([
            'app_id' => $ONE_SIGNAL_APP_ID,
            'include_player_ids' => $playerIdx,
            'data' => ["foo" => "NewMassage", "Id" => $order_id],
            'large_icon' => "ic_launcher_round.png",
            'contents' => ["en" => $de_content]
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json; charset=utf-8',
             "Authorization: Basic $ONE_SIGNAL_AUTH_KEY"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        curl_close($ch);
    }

    if ($update){ 
        
        
        // send pusher

          $order_info = [
            'id' => $order_id,
            'status' => $status,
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
            $event   = 'change_order_status';
            $data    = [
              'order_id' => $order_id,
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

        
        
        
        // ============================================================
        // CHILD URL API SYNC LOGIC 
        // ============================================================
        $child_query = "SELECT s.child_url, o.child_order_id 
                        FROM orders_zee o 
                        INNER JOIN shops s ON o.access_token = s.access_token 
                        WHERE o.id = " . intval($order_id) . " 
                        AND s.child_url IS NOT NULL 
                        AND s.child_url != '' 
                        LIMIT 1";

        $child_res = mysqli_query($conn, $child_query);

        if ($child_res && mysqli_num_rows($child_res) > 0) {
            $child_row = mysqli_fetch_assoc($child_res);
            $child_base_url = rtrim(trim($child_row['child_url']), '/'); 
            
            // Agar child_order_id empty hai to default DB ka order_id bhejega
            $child_order_id = !empty($child_row['child_order_id']) ? $child_row['child_order_id'] : $order_id;

            if (!empty($child_base_url)) {
                $full_child_api_url = $child_base_url . '/API/POS/update_order_status.php';

                $payload = [
                    'order_id'    => $child_order_id,
                    'action'      => $status,
                    'status'      => $status
                ];
                $ch_api = curl_init($full_child_api_url);
                curl_setopt($ch_api, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch_api, CURLOPT_POST, true);
                curl_setopt($ch_api, CURLOPT_POSTFIELDS, http_build_query($payload));
                curl_setopt($ch_api, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch_api, CURLOPT_SSL_VERIFYPEER, false);
                
                curl_exec($ch_api);
                curl_close($ch_api);
            }
        }
        // ============================================================
        
        
        header("Location: ../order_details.php?order_id=$order_id&Massage=Sucessfully updated order.");
        
    }
}


if(isset($_POST['updateCategory'])){
    include('../connection.php');
    
    $ProName = mysqli_real_escape_string($conn,$_POST['ProName']);
    $product_id = $_POST['product_id'];
    $sql = "UPDATE `categories` SET `name` = '$ProName' WHERE `id` = $product_id";
    $update = mysqli_query($conn,$sql);
    if($update){
         header("Location:../viewcategories.php?Massage=Sucessfully updated category.");
    }
}

// if(isset($_POST['updateSubCategory'])){
//      include('../connection.php');
//     $ProName = mysqli_real_escape_string($conn, $_POST['ProName']);
//     $product_id = $_POST['product_id'];
//     $sql = "UPDATE `sub_categories` SET `name` = '$ProName' WHERE `id` = $product_id";
//     $update = mysqli_query($conn,$sql);
//     if($update){
//          header("Location:../SubCat.php?Massage=Sucessfully updated sub category.");
//     }
// }

if(isset($_POST['updateSubCategoryImage'])){

    include('../connection.php');

    $id   = $_POST['id'];
    $type = $_POST['type'];

    if(!empty($_FILES['image']['name'])){

        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);

        $fileName = time() . "_" . rand(1000,9999) . "." . $ext;

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            "../Uploads/".$fileName
        );

        if($type == "img"){
            mysqli_query($conn,"
                UPDATE sub_categories
                SET img='$fileName'
                WHERE id='$id'
            ");
        }

        if($type == "banner_image"){
            mysqli_query($conn,"
                UPDATE sub_categories
                SET banner_image='$fileName'
                WHERE id='$id'
            ");
        }

        echo json_encode([
            "status" => true,
            "message" => "Image Updated"
        ]);
        exit;
    }
}





if(isset($_POST['updateSubCategory'])){

    include('../connection.php');

    $id       = $_POST['category_id'];
    $name     = mysqli_real_escape_string($conn,$_POST['name']);
    $discount = $_POST['discount'];
    $main_category_id=  $_POST['main_category_id'];

    mysqli_query($conn,"
        UPDATE sub_categories SET name='$name', discount='$discount', category_id  = $main_category_id WHERE id='$id'");

    mysqli_query($conn,"
        UPDATE products
        SET discount='$discount'
        WHERE sub_category_id='$id'
    ");

    echo json_encode([
        "status" => true,
        "message" => "Updated"
    ]);
    exit;
}


if (isset($_POST['btnSubmit_insertAreas'])) {

    $PostalCode = $_POST['PostalCode'];
    $minorderprice = $_POST['minorderprice'];
    $branch_id = $_POST['branch_id']; 

    include('../connection.php');


    $sql = "INSERT INTO `tbl_areas` (`area_name`, `min_order_amount`, `branch_id`) 
            VALUES ('$PostalCode', '$minorderprice', '$branch_id')";
            
    $insert = mysqli_query($conn, $sql);

    if ($insert) {
        header("Location:../addareas.php?Massage=Sucessfully added new area.");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

if(isset($_POST['updateProduct'])){
//     error_reporting(E_ALL);
// ini_set('display_errors', 1);
    include('../connection.php');
    include('../assets/config.php'); 
    $product_id = $_POST['product_id'];
    $ProName = mysqli_real_escape_string($conn,$_POST['ProName']);
    $ProDes = mysqli_real_escape_string($conn,$_POST['ProDes']);
    $ProCost = $_POST['ProCost'];
    $ProPrice = $_POST['ProPrice'];
    $ProDis = $_POST['ProDis'];
    $features = $_POST['features'];
    $status = mysqli_real_escape_string($conn,$_POST['status']);
    $tax = mysqli_real_escape_string($conn,$_POST['tax']);
    $sku_id = mysqli_real_escape_string($conn,$_POST['sku_id']);
    
    
    // $addon = $_POST['addon'];
    // $types = $_POST['types'];
    // $dressing = $_POST['dressing'];
    
    
    $sql = "UPDATE `products` SET `name`='$ProName',`description`='$ProDes',`cost`=$ProCost,`price`=$ProPrice,`discount`=$ProDis , `features` = '$features',  `status` = '$status', `sku_id`= '$sku_id',     `tax` = '$tax'  WHERE `id`=$product_id";
    $update = mysqli_query($conn,$sql);
    
    
    if($update){
         $monitor_sql = "INSERT INTO `website_requests` (`website_name`, `status`, `created_at`, `updated_at`) 
                        VALUES ('pizzablitz', '1' ,NOW(),NOW())";
        $monitor_update = mysqli_query($conn, $monitor_sql);

        if ($monitor_update) {
            header("Location:../manageproducts.php?&Massage=Sucessfully updated product.");
        } else {
            die("Error updating monitoring database: " . mysqli_error($monitor_con));
        }
        
        
    }
}


if(isset($_POST['updatefeaturedProduct'])){
    $addon_id = $_POST['product_id'];
    $addon_name = $_POST['Addon_name'];
    $addon_price = $_POST['Addon_price'];
    include('../connection.php');
    $sql = "UPDATE `add_on` SET `addon_name`='$addon_name',`addon_price`='$addon_price' WHERE `id`=$addon_id";
    $update = mysqli_query($conn,$sql);
    if($update){
         header("Location:../manage_addons.php?&Massage=Sucessfully updated product.");
    }
}


// ZEE
if(isset($_POST['updateSubAddon'])){
    
    include('../connection.php');
    $addon_id = $_POST['as_id'];
    
    $addon_title = $_POST['ao_title'];
    
    $addon_name = mysqli_real_escape_string($conn, $_POST['as_name']);
    
    $addon_price = $_POST['as_price'];
    $sql = "UPDATE `addon_sublist` SET `ao_title`='$addon_title',`as_name`='$addon_name',`as_price`='$addon_price' WHERE `as_id`=$addon_id";
    $update = mysqli_query($conn,$sql);
    if($update){
         header("Location:../view_addons.php?&Massage=Sucessfully updated Addons.");
    }
}


/*update adon title*/




/*end*/


/*update variation title*/


if(isset($_POST['updateVariationTitle'])){
    include('../connection.php');
    
    $id = $_POST['id'];
    $title = mysqli_real_escape_string($conn,$_POST['title']);
    
    $sql = "UPDATE `variation` SET `title`= '$title' WHERE id = $id";
    $update = mysqli_query($conn,$sql);
    if($update){
         header("Location:../managevariations.php?&Massage=Sucessfully updated variation title.");
    }
}


/*end*/


//updateSubTypes
if(isset($_POST['updateSubTypes'])){
    include('../connection.php');
    
    $ts_id = $_POST['ts_id'];
     $t_id = $_POST['t_id'];
    // $type_title = $_POST['type_title'];
    
    $type_title_user = $_POST['type_title_user'];
    
    $ts_name = mysqli_real_escape_string($conn, $_POST['ts_name']);
    $type_title = mysqli_real_escape_string($conn, $_POST['type_title']);
    
    $sql = "UPDATE `types_sublist` SET `type_title`='$type_title',`type_title_user`='$type_title_user',`ts_name`='$ts_name' WHERE `ts_id`=$ts_id";
    $update = mysqli_query($conn,$sql);
    if($update){
         header("Location:../update_types.php?id=".$t_id."&Massage=Sucessfully updated Types.");
    }
}



//updateSubTypes
if(isset($_POST['updateSubVariation']))
{
    include('../connection.php');
    
    $id = $_POST['id'];
    $pro_id = $_POST['name'];
    $sub_title = mysqli_real_escape_string($conn, $_POST['sub_title']);
    $is_primary = $_POST['is_primary'];

    // STEP 1: If this is set as primary, reset old primary first
    if($is_primary == 1){
        $reset = "UPDATE variation_with_product 
                  SET is_primary = 0 
                  WHERE var_id = (SELECT var_id FROM variation_with_product WHERE id = $id)";
        mysqli_query($conn, $reset);
    }

    // STEP 2: Update current record
    $sql = "UPDATE variation_with_product 
            SET product_id = $pro_id,
                sub_title = '$sub_title',
                is_primary = $is_primary 
            WHERE id = $id";

    $update = mysqli_query($conn, $sql);

    if($update){
        header("Location:../managevariations.php?Massage=Successfully updated Types.");
    }
}
//end

//updateSubDressings

if(isset($_POST['updateSubDressings'])){
    
    include('../connection.php');
    
    $ds_id = $_POST['ds_id'];
     $d_id = $_POST['d_id'];
    //  $dressing_title = $POST['dressing_title'];
    
     $dressing_title_user = '';
    
    $dressing_name = mysqli_real_escape_string($conn,$_POST['dressing_name']);
        $dressing_title = mysqli_real_escape_string($conn,$_POST['dressing_title']);
    
    $sql = "UPDATE `dressing_sublist` SET `dressing_title`='$dressing_title',`dressing_title_user`='$dressing_title_user',`dressing_name`='$dressing_name' WHERE `ds_id`=$ds_id";
    $update = mysqli_query($conn,$sql);
    if($update){
         header("Location:../update_dressing.php?id=".$d_id."&Massage=Sucessfully updated Dressing.");
    }
}


// ZEE


if(isset($_POST['updateInventory'])){
    
    include('../connection.php');
    
    $Type = $_POST['Type'];
 
    if($Type == "add"){
       $availabale_qty = $_POST['old_qty'];
       $product_id= $_POST['product_id'];
       $newqty = $_POST['newqty'] + $availabale_qty;
         $sql = "UPDATE `products` SET `qty` = $newqty Where `id` = $product_id";
        $update = mysqli_query($conn,$sql);
        if($update){
             $sqladd = "INSERT INTO `stock_log`(`product_id`, `qty`, `type`) VALUES ($product_id,$newqty,'$Type')";
             $add = mysqli_query($conn,$sqladd);
             if($add){
                 header("Location:../manageinventory.php?Massage=Sucessfully updated inventory."); 
             }
            
        }
        
        
    }else if($Type == "sub"){
        $availabale_qty = $_POST['old_qty'];
       $product_id= $_POST['product_id'];
       $newqty = $availabale_qty - $_POST['newqty'];
       include('../connection.php');
         $sql = "UPDATE `products` SET `qty` = $newqty Where `id` = $product_id";
        $update = mysqli_query($conn,$sql);
        if($update){
             $sqladd = "INSERT INTO `stock_log`(`product_id`, `qty`, `type`) VALUES ($product_id,$newqty,'$Type')";
             $add = mysqli_query($conn,$sqladd);
             if($add){
                 header("Location:../manageinventory.php?Massage=Sucessfully updated inventory."); 
             }
            
        }
        
    }
    
}
  
if(isset($_POST['btnSubmit_privacypolicy'])){
       include('../connection.php');
    $privacy = $_POST['privacy'];
    $privacy = mysqli_real_escape_string($conn, $_POST['privacy']);
          $sql = "UPDATE privacy_policy 
                SET privacy = '$privacy'";
             $add = mysqli_query($conn,$sql);
             if($add){
                 header("Location:../addprivacypolicy.php?Massage=Sucessfully Updated Privacy"); 
           
            
        }
        

    
}

// if(isset($_POST['btnSubmit_insertTimings'])){
//     // $timings = $_POST;
//     $Mon_start_time=$_POST['Mon_start_time'];
//     $Mon_end_time=$_POST['Mon_end_time'];
//     $Tue_start_time=$_POST['Tue_start_time'];
//     $Tue_end_time=$_POST['Tue_end_time'];
//     $Wed_start_time=$_POST['Wed_start_time'];
//     $Wed_end_time=$_POST['Wed_end_time'];
//     $Thur_start_time=$_POST['Thr_start_time'];
//     $Thur_end_time=$_POST['Thr_end_time'];
//     $Fri_start_time=$_POST['Fri_start_time'];
//     $Fri_end_time=$_POST['Fri_end_time'];
//     $Sat_start_time=$_POST['Sat_start_time'];
//     $Sat_end_time=$_POST['Sat_end_time'];
//     $Sun_start_time=$_POST['Sun_start_time'];
//     $Sun_end_time=$_POST['Sun_end_time'];
//     // var_dump($_POST);
//     // die();

//         include('../connection.php');
//         $sqlupdate1 = "UPDATE `tbl_working_hours` SET `start_time` = '$Mon_start_time' , `end_time` = '$Mon_end_time' WHERE `day` = 'Mon'";
//         $update = mysqli_query($conn,$sqlupdate1);
        
//         $sqlupdate2 = "UPDATE `tbl_working_hours` SET `start_time`= '$Tue_start_time', `end_time`='$Tue_end_time' WHERE day='Tue'";
//         $update = mysqli_query($conn,$sqlupdate2);
        
//         echo $sqlupdate3 = "UPDATE `tbl_working_hours` SET `start_time`='$Wed_start_time', `end_time`='$Wed_end_time' WHERE day='Wed'";
//         $update = mysqli_query($conn,$sqlupdate3);
        
//          $sqlupdate4 = "UPDATE `tbl_working_hours` SET `start_time`='$Thur_start_time', `end_time`='$Thur_end_time' WHERE day='Thu'";
//         $update = mysqli_query($conn,$sqlupdate4);
        
//         echo $sqlupdate5 = "UPDATE `tbl_working_hours` SET `start_time`='$Fri_start_time', `end_time`='$Fri_end_time' WHERE day='Fri'";
//         $update = mysqli_query($conn,$sqlupdate5);
        
//         echo $sqlupdate6 = "UPDATE `tbl_working_hours` SET `start_time`='$Sat_start_time', `end_time`='$Sat_end_time' WHERE day='Sat'";
//         $update = mysqli_query($conn,$sqlupdate6);
        
//         echo $sqlupdate7 = "UPDATE `tbl_working_hours` SET `start_time`='$Sun_start_time', `end_time`='$Sun_end_time' WHERE day='Sun'";
//         $update = mysqli_query($conn,$sqlupdate7);
         
//         if($update){
//             header("Location:../managetimings.php?Massage=Sucessfully updated timings."); 
//         }
    
// }


if (isset($_POST['btnSubmit_insertTimings'])) {
    include('../connection.php');

    // Get is_open status
    $is_open = isset($_POST['is_open']) ? 1 : 0;

    // Update or insert into your settings table
    $check = mysqli_query($conn, "SELECT * FROM `system_setting` LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE `system_setting` SET `is_open` = $is_open");
    } else {
        mysqli_query($conn, "INSERT INTO `system_setting` (`is_open`) VALUES ($is_open)");
    }

    // Days list
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    foreach ($days as $day) {
        $dayKey = strtolower(substr($day, 0, 3)); // mon, tue, etc.

        $from1 = $_POST[$dayKey . '_from1'] ?? '00:00:00';
        $to1   = $_POST[$dayKey . '_to1'] ?? '00:00:00';
        $from2 = $_POST[$dayKey . '_from2'] ?? '00:00:00';
        $to2   = $_POST[$dayKey . '_to2'] ?? '00:00:00';

        $is_holiday = isset($_POST[$dayKey . '_holiday']) ? 1 : 0;

        // Check if record exists
        $check = mysqli_query($conn, "SELECT id FROM tbl_working_hours WHERE day = '$day'");
        if (mysqli_num_rows($check) > 0) {
            // Update
            $update = mysqli_query($conn, "
                UPDATE tbl_working_hours 
                SET start_time_1 = '$from1', end_time_1 = '$to1',
                    start_time_2 = '$from2', end_time_2 = '$to2',
                    is_holiday = '$is_holiday'
                WHERE day = '$day'
            ");
        }
    }

  header("Location:../managetimings.php?Massage=Sucessfully updated timings."); 
}


if(isset($_POST['btnSubmit_termscondition'])){
       include('../connection.php');
      
    $privacy = mysqli_real_escape_string($conn, $_POST['terms']);


             $sqladd = "UPDATE terms_condition 
                SET terms_condition = '$privacy'";
             $add = mysqli_query($conn,$sqladd);
             if($add){
                 header("Location:../addterms_condition.php?Massage=Sucessfully Updated Terms Conditions"); 
           
            
        }
        

    
}


if (isset($_POST['updateDeals'])) {
    include('../connection.php');

    // Deal data
    $deal_id = $_POST['deal_id'];
    $deal_name = $_POST['deal_name'];
    $deal_description = $_POST['deal_description'];
    $deal_cost = $_POST['deal_cost'];
    $deal_price = $_POST['deal_price'];
    $deal_items_number = $_POST['deal_items_number'];
    $status = $_POST['status'];

    // Image handling
    $image_path = '';
    if (isset($_FILES['deal_image']) && $_FILES['deal_image']['error'] == 0) {
        $filename = basename($_FILES['deal_image']['name']);
        $target_dir = "../Uploads/";
        $filepath = $target_dir . $filename;

        if (move_uploaded_file($_FILES['deal_image']['tmp_name'], $filepath)) {
            // Save relative path only
            $image_path =  $filename;
        }
    }

    // Update main deal record
    $sql = "UPDATE `deals` SET  
                `deal_name`='$deal_name',  
                `deal_description`='$deal_description',  
                `deal_cost`='$deal_cost', 
                `deal_price`='$deal_price', 
                `deal_items_number`='$deal_items_number', 
                `status`='$status'";
    if ($image_path) {
        $sql .= ", `deal_image`='$image_path'";
    }
    $sql .= " WHERE `deal_id`='$deal_id'";

    $success = mysqli_query($conn, $sql);

    // Update each deal item

        foreach ($_POST['deal_title'] as $i => $title) {
            $freeItems = $_POST['num_free_items'][$i];
            $selectedProducts = isset($_POST['checkboxid'][$i]) ? $_POST['checkboxid'][$i] : [];
            $deal_subdata = json_encode(['product_id' => $selectedProducts]);
            $itemId = isset($_POST['deal_item_ids'][$i]) ? $_POST['deal_item_ids'][$i] : '';

            if (!empty($itemId)) {
                $update = "UPDATE `deal_items` SET 
                                `di_title`='$title', 
                                `di_num_free_items`='$freeItems', 
                                `deal_subdata`='$deal_subdata' 
                           WHERE `di_id` = '$itemId'";
                mysqli_query($conn, $update);
            }
        }

        echo "<script>
                alert('Deal and items updated successfully');
                window.location.href='../view_deals.php';
              </script>";
   
}


?>