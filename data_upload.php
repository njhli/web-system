<?php
$page_title = 'report_upload';
include ('./includes/header_admin.html');
$acronym = preg_replace('/[^A-Za-z0-9_-]/', '_', $_POST['acronym'] ?? '');
$target_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads'
    . DIRECTORY_SEPARATOR . $acronym . DIRECTORY_SEPARATOR;

if ($acronym <= 0) {
    exit('Invalid instrument ID.');
}

if (!is_dir($target_dir) && !mkdir($target_dir, 0755, true)) {
    exit('Could not create the instrument folder.');
}

$target_file = $target_dir . basename($_FILES["data_upload"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));

//file already exists
if (file_exists($target_file)) {
  $uploadOk = 0;
}

//file size
if ($_FILES["data_upload"]["size"] > 9000000) {
  echo "Sorry, your file is too large.";
  $uploadOk = 0;
}

//file formats
if($imageFileType != "pdf" && $imageFileType != "doc" && $imageFileType != "docx" ) {
  echo "Sorry, only pdf, docx & doc files are allowed.";
  $uploadOk = 0;
}

if ($uploadOk == 0) {
  echo "Sorry, your file already uploaded.";
  echo '<p><a href="instrument_view.php">Back to instruments</a></p>';

} else {
  if (move_uploaded_file($_FILES["data_upload"]["tmp_name"], $target_file)) {
    echo "The file ". htmlspecialchars( basename( $_FILES["data_upload"]["name"])). " has been uploaded.";
  } else {
    echo "Sorry, there was an error uploading your file.";
  }
  echo '<p><a href="instrument_view.php">Back to instruments</a></p>';
}
?>