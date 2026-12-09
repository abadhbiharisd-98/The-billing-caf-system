<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', 0);

class Action
{
    private $db;

    public function __construct()
    {
        ob_start();
        include __DIR__ . '/db_connect.php';
        $this->db = $conn;
    }

    public function __destruct()
    {
        if ($this->db instanceof mysqli && $this->db->connect_errno === 0) {
            @$this->db->close();
        }
        if (ob_get_level() > 0) {
            @ob_end_flush();
        }
    }

    private function isDbReady(): bool
    {
        return $this->db instanceof mysqli && $this->db->connect_errno === 0;
    }

    private function esc($val): string
    {
        if (!$this->isDbReady()) {
            return (string) ($val ?? '');
        }
        return $this->db->real_escape_string((string) ($val ?? ''));
    }

    public function login()
    {
        if (!$this->isDbReady()) {
            return 3;
        }
        $username = $this->esc($_POST['username'] ?? '');
        $password = md5((string) ($_POST['password'] ?? ''));
        $qry = $this->db->query("SELECT * FROM users WHERE username = '{$username}' AND password = '{$password}'");
        if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
            $row = $qry->fetch_assoc();
            if (is_array($row)) {
                foreach ($row as $key => $value) {
                    if ($key !== 'password') {
                        $_SESSION['login_' . $key] = $value;
                    }
                }
            }
            return 1;
        }
        return 3;
    }

    public function login2()
    {
        if (!$this->isDbReady()) {
            return 3;
        }
        $email = $this->esc($_POST['email'] ?? '');
        $password = md5((string) ($_POST['password'] ?? ''));
        $qry = $this->db->query("SELECT * FROM complainants WHERE email = '{$email}' AND password = '{$password}'");
        if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
            $row = $qry->fetch_assoc();
            if (is_array($row)) {
                foreach ($row as $key => $value) {
                    if ($key !== 'password') {
                        $_SESSION['login_' . $key] = $value;
                    }
                }
            }
            return 1;
        }
        return 3;
    }

    public function logout()
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        header('location:login.php');
        exit;
    }

    public function logout2()
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        header('location:../index.php');
        exit;
    }

    public function save_user()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $name = $this->esc($_POST['name'] ?? '');
        $username = $this->esc($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $type = isset($_POST['type']) && $_POST['type'] !== '' ? (int) $_POST['type'] : 2;

        $data = " name = '{$name}' ";
        $data .= ", username = '{$username}' ";
        if ($password !== '') {
            $data .= ", password = '" . md5($password) . "' ";
        }
        $data .= ", type = {$type} ";

        $chkQry = $this->db->query("SELECT id FROM users WHERE username = '{$username}'" . ($id > 0 ? " AND id != {$id}" : ''));
        $chk = ($chkQry && $chkQry instanceof mysqli_result) ? $chkQry->num_rows : 0;
        if ($chk > 0) {
            return 2;
        }

        if ($id === 0) {
            $save = $this->db->query("INSERT INTO users SET " . $data);
        } else {
            $save = $this->db->query("UPDATE users SET " . $data . " WHERE id = " . $id);
        }
        if ($save) {
            return 1;
        }
        return 0;
    }

    public function delete_user()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            return 0;
        }
        $delete = $this->db->query("DELETE FROM users WHERE id = " . $id);
        if ($delete) {
            return 1;
        }
        return 0;
    }

    public function signup()
    {
        if (!$this->isDbReady()) {
            return 3;
        }
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $name = $this->esc($_POST['name'] ?? '');
        $email = $this->esc($_POST['email'] ?? '');
        $address = $this->esc($_POST['address'] ?? '');
        $contact = $this->esc($_POST['contact'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $data = " name = '{$name}' ";
        $data .= ", email = '{$email}' ";
        $data .= ", address = '{$address}' ";
        $data .= ", contact = '{$contact}' ";
        $data .= ", password = '" . md5($password) . "' ";

        $chkQry = $this->db->query("SELECT id FROM complainants WHERE email = '{$email}'" . ($id > 0 ? " AND id != {$id}" : ''));
        $chk = ($chkQry && $chkQry instanceof mysqli_result) ? $chkQry->num_rows : 0;
        if ($chk > 0) {
            return 3;
        }
        if ($id === 0) {
            $save = $this->db->query("INSERT INTO complainants SET {$data}");
        } else {
            $save = $this->db->query("UPDATE complainants SET {$data} WHERE id = {$id}");
        }
        if ($save) {
            if ($id === 0) {
                $id = (int) $this->db->insert_id;
            }
            $qry = $this->db->query("SELECT * FROM complainants WHERE id = {$id}");
            if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
                $row = $qry->fetch_assoc();
                if (is_array($row)) {
                    foreach ($row as $key => $value) {
                        if ($key !== 'password') {
                            $_SESSION['login_' . $key] = $value;
                        }
                    }
                }
                return 1;
            }
            return 3;
        }
        return 3;
    }

    public function update_account()
    {
        if (!$this->isDbReady() || empty($_SESSION['login_id'])) {
            return 0;
        }
        $loginId = (int) $_SESSION['login_id'];
        $firstname = $this->esc($_POST['firstname'] ?? '');
        $lastname = $this->esc($_POST['lastname'] ?? '');
        $email = $this->esc($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $data = " name = '{$firstname} {$lastname}' ";
        $data .= ", username = '{$email}' ";
        if ($password !== '') {
            $data .= ", password = '" . md5($password) . "' ";
        }
        $chkQry = $this->db->query("SELECT id FROM users WHERE username = '{$email}' AND id != {$loginId}");
        $chk = ($chkQry && $chkQry instanceof mysqli_result) ? $chkQry->num_rows : 0;
        if ($chk > 0) {
            return 2;
        }
        $save = $this->db->query("UPDATE users SET {$data} WHERE id = {$loginId}");
        if ($save) {
            $bioData = '';
            foreach ($_POST as $k => $v) {
                if ($k === 'password' || is_numeric($k)) {
                    continue;
                }
                $escaped = $this->esc($v);
                $bioData .= ($bioData === '' ? '' : ', ') . "{$k} = '{$escaped}'";
            }
            if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
                $fname = strtotime(date('y-m-d H:i')) . '_' . basename((string) $_FILES['img']['name']);
                @move_uploaded_file($_FILES['img']['tmp_name'], __DIR__ . '/assets/uploads/' . $fname);
                $bioData .= ($bioData === '' ? '' : ', ') . "avatar = '" . $this->esc($fname) . "'";
            }
            if (!empty($_SESSION['bio']['id']) && $bioData !== '') {
                $bioId = (int) $_SESSION['bio']['id'];
                $this->db->query("UPDATE alumnus_bio SET {$bioData} WHERE id = {$bioId}");
            }
            if ($bioData !== '') {
                foreach ($_SESSION as $key => $value) {
                    unset($_SESSION[$key]);
                }
                $login = $this->login2();
                if ($login) {
                    return 1;
                }
            }
            return 1;
        }
        return 0;
    }

    public function save_settings()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $name = $this->esc(str_replace("'", "&#x2019;", (string) ($_POST['name'] ?? '')));
        $email = $this->esc($_POST['email'] ?? '');
        $contact = $this->esc($_POST['contact'] ?? '');
        $about = $this->esc(htmlentities(str_replace("'", "&#x2019;", (string) ($_POST['about'] ?? ''))));

        $data = " name = '{$name}' ";
        $data .= ", email = '{$email}' ";
        $data .= ", contact = '{$contact}' ";
        $data .= ", about_content = '{$about}' ";

        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $fname = strtotime(date('y-m-d H:i')) . '_' . basename((string) $_FILES['img']['name']);
            @move_uploaded_file($_FILES['img']['tmp_name'], __DIR__ . '/assets/uploads/' . $fname);
            $data .= ", cover_img = '" . $this->esc($fname) . "' ";
        }

        $chk = $this->db->query("SELECT id FROM system_settings LIMIT 1");
        if ($chk && $chk instanceof mysqli_result && $chk->num_rows > 0) {
            $save = $this->db->query("UPDATE system_settings SET " . $data);
        } else {
            $save = $this->db->query("INSERT INTO system_settings SET " . $data);
        }
        if ($save) {
            $qry = $this->db->query("SELECT * FROM system_settings LIMIT 1");
            if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
                $row = $qry->fetch_assoc();
                if (is_array($row)) {
                    foreach ($row as $key => $value) {
                        $_SESSION['system'][$key] = $value;
                    }
                }
            }
            return 1;
        }
        return 0;
    }

    public function save_category()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $name = $this->esc($_POST['name'] ?? '');
        $description = $this->esc($_POST['description'] ?? '');

        $data = " name='{$name}', description='{$description}' ";

        $checkQry = $this->db->query("SELECT id FROM categories WHERE name = '{$name}'" . ($id > 0 ? " AND id != {$id}" : ''));
        $check = ($checkQry && $checkQry instanceof mysqli_result) ? $checkQry->num_rows : 0;
        if ($check > 0) {
            return 2;
        }
        if ($id === 0) {
            $save = $this->db->query("INSERT INTO categories SET {$data}");
        } else {
            $save = $this->db->query("UPDATE categories SET {$data} WHERE id = {$id}");
        }
        if ($save) {
            return 1;
        }
        return 0;
    }

    public function delete_category()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            return 0;
        }
        $delete = $this->db->query("DELETE FROM categories WHERE id = " . $id);
        if ($delete) {
            return 1;
        }
        return 0;
    }

    public function save_product()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $category_id = (int) ($_POST['category_id'] ?? 0);
        $name = $this->esc($_POST['name'] ?? '');
        $description = $this->esc($_POST['description'] ?? '');
        $priceRaw = str_replace(',', '', (string) ($_POST['price'] ?? '0'));
        $price = is_numeric($priceRaw) ? (float) $priceRaw : 0.0;
        $status = isset($_POST['status']) ? 1 : 0;

        $data = " category_id = {$category_id}, name = '{$name}', description = '{$description}', price = {$price}, status = {$status} ";

        $checkQry = $this->db->query("SELECT id FROM products WHERE name = '{$name}'" . ($id > 0 ? " AND id != {$id}" : ''));
        $check = ($checkQry && $checkQry instanceof mysqli_result) ? $checkQry->num_rows : 0;
        if ($check > 0) {
            return 2;
        }
        if ($id === 0) {
            $save = $this->db->query("INSERT INTO products SET {$data}");
        } else {
            $save = $this->db->query("UPDATE products SET {$data} WHERE id = {$id}");
        }
        if ($save) {
            return 1;
        }
        return 0;
    }

    public function delete_product()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            return 0;
        }
        $delete = $this->db->query("DELETE FROM products WHERE id = " . $id);
        if ($delete) {
            return 1;
        }
        return 0;
    }

    public function save_order()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $total_amount = (float) str_replace(',', '', (string) ($_POST['total_amount'] ?? '0'));
        $total_tendered = (float) str_replace(',', '', (string) ($_POST['total_tendered'] ?? '0'));
        $order_number = (int) ($_POST['order_number'] ?? 0);

        $data = " total_amount = {$total_amount} ";
        $data .= ", amount_tendered = {$total_tendered} ";
        $data .= ", order_number = {$order_number} ";

        if ($id === 0) {
            $i = 0;
            $ref_no = '';
            while ($i === 0) {
                $rand = mt_rand(1, 999999999999);
                $ref_no = sprintf("%'012d", $rand);
                $chk = $this->db->query("SELECT id FROM orders WHERE ref_no = '{$ref_no}'");
                if (!$chk || !($chk instanceof mysqli_result) || $chk->num_rows <= 0) {
                    $i = 1;
                }
            }
            $data .= ", ref_no = '{$ref_no}' ";
            $save = $this->db->query("INSERT INTO orders SET {$data}");
            if ($save) {
                $id = (int) $this->db->insert_id;
            }
        } else {
            $save = $this->db->query("UPDATE orders SET {$data} WHERE id = {$id}");
        }

        if ($save && $id > 0) {
            $item_id = isset($_POST['item_id']) && is_array($_POST['item_id']) ? $_POST['item_id'] : [];
            $product_id = isset($_POST['product_id']) && is_array($_POST['product_id']) ? $_POST['product_id'] : [];
            $qty = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : [];
            $price = isset($_POST['price']) && is_array($_POST['price']) ? $_POST['price'] : [];
            $amount = isset($_POST['amount']) && is_array($_POST['amount']) ? $_POST['amount'] : [];

            $ids = array_filter(array_map('intval', $item_id));
            if (!empty($ids)) {
                $idList = implode(',', $ids);
                $this->db->query("DELETE FROM order_items WHERE order_id = {$id} AND id NOT IN ({$idList})");
            } else {
                $this->db->query("DELETE FROM order_items WHERE order_id = {$id}");
            }

            foreach ($item_id as $k => $v) {
                $pid = (int) ($product_id[$k] ?? 0);
                $q = (int) ($qty[$k] ?? 0);
                $p = (float) ($price[$k] ?? 0);
                $a = (float) ($amount[$k] ?? 0);
                $itemData = " order_id = {$id}, product_id = {$pid}, qty = {$q}, price = {$p}, amount = {$a} ";
                $existingItemId = (int) $v;
                if ($existingItemId <= 0) {
                    $this->db->query("INSERT INTO order_items SET {$itemData}");
                } else {
                    $this->db->query("UPDATE order_items SET {$itemData} WHERE id = {$existingItemId}");
                }
            }
            return $id;
        }
        return 0;
    }

    public function delete_order()
    {
        if (!$this->isDbReady()) {
            return 0;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            return 0;
        }
        $delete = $this->db->query("DELETE FROM orders WHERE id = " . $id);
        $this->db->query("DELETE FROM order_items WHERE order_id = " . $id);
        if ($delete) {
            return 1;
        }
        return 0;
    }
}
