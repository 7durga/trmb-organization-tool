<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (isset($_GET['caste_id'])) {
    $caste_id = $_GET['caste_id'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT * FROM sub_castes WHERE caste_id = :caste_id ORDER BY sub_caste_name";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":caste_id", $caste_id);
    $stmt->execute();
    
    $sub_castes = $stmt->fetchAll();
    echo json_encode($sub_castes);
}
?>
