<?php  
    
    mysqli_report(MYSQLI_REPORT_OFF);

    
        define('DB_SERVER', 'localhost');
        define('DB_USERNAME', 'caps_user');
        define('DB_PASSWORD', 'LoA_capsdb123!');
        define('DB_NAME', 'caps_db');

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
     // Check connection 
    if($conn === false){ exit("ERROR: Could not connect. " . mysqli_connect_error()); } 
?>