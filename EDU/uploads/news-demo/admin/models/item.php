<?php
class Item extends Db
{
    //Viet cac phuong thuc truy van du lieu
    public function getAllItem()
    {
        $sql = self::$connection->prepare("SELECT `items`.`id`,`title`,`excerpt`,`content`,`image`,`featured`,`views`,`created_at`, `categories`.`name` AS 'cate_name', `author`.`name` AS 'author_name'
                                            FROM `items`,`categories`,`author` 
                                            WHERE `items`.`category` = `categories`.`id`
                                            AND `items`.`author` = `author`.`id`
                                            ORDER BY `id` DESC;");
        $sql->execute();
        $items = array();
        $items = $sql->get_result(); // get result first
        return $items->fetch_all(MYSQLI_ASSOC); //return an array
    }
    //Viet phuong thuc lay ra 5 tin noi bat moi nhat
    public function get5NewestItem()
    {
        $sql = self::$connection->prepare("SELECT `items`.`id`,`title`,`excerpt`,`content`,`image`,`featured`,`views`,`created_at`, `categories`.`name` AS 'cate_name', `author`.`name` AS 'author_name'
                                            FROM `items`,`categories`,`author` 
                                            WHERE `items`.`category` = `categories`.`id`
                                            AND `items`.`author` = `author`.`id`
                                            AND `featured` = 1
                                            ORDER BY `created_at` DESC
                                            LIMIT 0,5;");
        $sql->execute();
        $items = array();
        $items = $sql->get_result(); // get result first
        return $items->fetch_all(MYSQLI_ASSOC); //return an array
    }
    //Viet phuong thuc lay ra tin theo loai 
    public function getItemsByCate($cate_id)
    {
        $sql = self::$connection->prepare("SELECT `items`.`id`,`title`,`excerpt`,`content`,`image`,`featured`,`views`,`created_at`, `categories`.`name` AS 'cate_name', `author`.`name` AS 'author_name'
FROM `items`,`categories`,`author` 
WHERE `items`.`category` = `categories`.`id`
AND `items`.`author` = `author`.`id`
AND `categories`.`id` = ?;");
        $sql->bind_param("i", $cate_id);
        $sql->execute();
        $items = array();
        $items = $sql->get_result(); // get result first
        return $items->fetch_all(MYSQLI_ASSOC); //return an array
    }
    //Viet phuong thuc lay ra chi tiet 1 tin theo id
    public function getItemById($id)
    {
        $sql = self::$connection->prepare("SELECT `items`.`id`,`title`,`excerpt`,`content`,`image`,`featured`,`views`,`created_at`, `categories`.`name` AS 'cate_name', `author`.`name` AS 'author_name'
FROM `items`,`categories`,`author` 
WHERE `items`.`category` = `categories`.`id`
AND `items`.`author` = `author`.`id`
AND `items`.`id` = ?;");
        $sql->bind_param("i", $id);
        $sql->execute();
        $items = array();
        $items = $sql->get_result(); // get result first
        return $items->fetch_all(MYSQLI_ASSOC); //return an array
    }
    //viet phuong thuc search, tim kiem theo cot title 
    public function search($keyword)
    {
        $sql = self::$connection->prepare("SELECT `items`.`id`,`title`,`excerpt`,`content`,`image`,`featured`,`views`,`created_at`, `categories`.`name` AS 'cate_name', `author`.`name` AS 'author_name'
FROM `items`,`categories`,`author` 
WHERE `items`.`category` = `categories`.`id`
AND `items`.`author` = `author`.`id`
AND `items`.`title` LIKE ?;");
        $keyword = "%$keyword%";
        $sql->bind_param("s", $keyword);
        $sql->execute();
        $items = array();
        $items = $sql->get_result(); // get result first
        return $items->fetch_all(MYSQLI_ASSOC); //return an array
    }
    //viet phuong thuc search, tim kiem theo cot title, có phân trang
    public function search_pagination($keyword,$current_page,$limit)
    {
        $start = ($current_page -1)*$limit;
        $sql = self::$connection->prepare("SELECT `items`.`id`,`title`,`excerpt`,`content`,`image`,`featured`,`views`,`created_at`, `categories`.`name` AS 'cate_name', `author`.`name` AS 'author_name'
FROM `items`,`categories`,`author` 
WHERE `items`.`category` = `categories`.`id`
AND `items`.`author` = `author`.`id`
AND `items`.`title` LIKE ?
LIMIT ?,?;");
        $keyword = "%$keyword%";
        $sql->bind_param("sii", $keyword,$start,$limit);
        $sql->execute();
        $items = array();
        $items = $sql->get_result(); // get result first
        return $items->fetch_all(MYSQLI_ASSOC); //return an array
    }
    function paginate($url, $total_records, $limit, $current_page)
    {
        $total_pages = ceil($total_records / $limit);
        if ($total_pages <= 1) return "";
        // Kiểm tra URL đã có tham số chưa để dùng ? hoặc & cho phù hợp
        $connector = (strpos($url, '?') === false) ? '?' : '&';
        $links = "<ul class='pagination'>";
        // Nút "Trang trước"
        if ($current_page > 1) {
            $prev = $current_page - 1;
            $links .= "<li><a href='{$url}{$connector}page={$prev}'> &laquo; Trước</a></li>";
        }
        $delta = 2;
        for ($j = 1; $j <= $total_pages; $j++) {
            if ($j == 1 || $j == $total_pages || ($j >= $current_page - $delta && $j <= $current_page + $delta)) {
                $active = ($j == $current_page) ? "class='active' " : "";
                // Nối tham số page vào URL
                $links .= "<li><a href='{$url}{$connector}page={$j}' $active> $j </a></li>";
            } elseif ($j == $current_page - $delta - 1 || $j == $current_page + $delta + 1) {
                $links .= "<li><span>...</span></li>";
            }
        }
        // Nút "Trang sau"
        if ($current_page < $total_pages) {
            $next = $current_page + 1;
            $links .= "<li><a href='{$url}{$connector}page={$next}'> Sau &raquo; </a></li>";
        }
        $links .= "</ul>";
        return $links;
    }
     //Viet phuong thuc them item
     public function createItem($title,$excerpt,$content,$catagory,$feature,$view,$author)
     {
         $sql = self::$connection->prepare("INSERT 
         INTO `items`( `title`, `excerpt`, `content`,`category`, `featured`, `views`, `author`) 
         VALUES (?,?,?,?,?,?,?)");
         $sql->bind_param("sssiiii", $title,$excerpt,$content,$catagory,$feature,$view,$author);
         return $sql->execute();
     }
}
