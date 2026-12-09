<?php
ob_start();
$action = $_GET['action'] ?? '';
include __DIR__ . '/admin_class.php';
$crud = new Action();

switch ($action) {
    case 'login':
        $login = $crud->login();
        if ($login) {
            echo $login;
        }
        break;
    case 'login2':
        $login = $crud->login2();
        if ($login) {
            echo $login;
        }
        break;
    case 'logout':
        $logout = $crud->logout();
        if ($logout) {
            echo $logout;
        }
        break;
    case 'logout2':
        $logout = $crud->logout2();
        if ($logout) {
            echo $logout;
        }
        break;
    case 'save_user':
        $save = $crud->save_user();
        if ($save) {
            echo $save;
        }
        break;
    case 'delete_user':
        $save = $crud->delete_user();
        if ($save) {
            echo $save;
        }
        break;
    case 'signup':
        $save = $crud->signup();
        if ($save) {
            echo $save;
        }
        break;
    case 'update_account':
        $save = $crud->update_account();
        if ($save) {
            echo $save;
        }
        break;
    case 'save_settings':
        $save = $crud->save_settings();
        if ($save) {
            echo $save;
        }
        break;
    case 'save_category':
        $save = $crud->save_category();
        if ($save) {
            echo $save;
        }
        break;
    case 'delete_category':
        $delete = $crud->delete_category();
        if ($delete) {
            echo $delete;
        }
        break;
    case 'save_product':
        $save = $crud->save_product();
        if ($save) {
            echo $save;
        }
        break;
    case 'delete_product':
        $delete = $crud->delete_product();
        if ($delete) {
            echo $delete;
        }
        break;
    case 'save_order':
        $save = $crud->save_order();
        if ($save) {
            echo $save;
        }
        break;
    case 'delete_order':
        $delete = $crud->delete_order();
        if ($delete) {
            echo $delete;
        }
        break;
}

if (ob_get_level() > 0) {
    ob_end_flush();
}
