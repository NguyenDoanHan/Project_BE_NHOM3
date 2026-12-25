<?php
var_dump($_POST);
$title = $_POST['title'];
$excerpt = $_POST['excerpt'];
$content = $_POST['content'];
$category = $_POST['category'];
$featured = $_POST['featured'];
$views = $_POST['views'];
$author = $_POST['author'];
require "config.php";
require "models/db.php";
require "models/item.php";
$item = new Item;
$item->createItem($title,$excerpt,$content,$category,$featured,$views,$author);
header('Location: index.php');