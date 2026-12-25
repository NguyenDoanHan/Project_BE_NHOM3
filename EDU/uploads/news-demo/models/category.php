<?php
class Category extends Db
{
    //Viet phuong thuc lay len tat ca ten cate
    public function getAllCates()
    {
        $sql = self::$connection->prepare("SELECT * FROM `categories`");
        $sql->execute();
        $items = array();
        $items = $sql->get_result(); // get result first
        return $items->fetch_all(MYSQLI_ASSOC); //return an array
    }
}
