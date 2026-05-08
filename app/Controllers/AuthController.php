<?php
require_once APP_PATH . '/Controllers/AuthController.php';

class AuthController extends Controller {

    public function loginPage(): void {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth.login');
    }

    public function login(): void {
        $username = trim($this->post('username', ''));
        $password = $this->post('password', '');

        if (Auth::login($username, $password)) {
            $this->redirect('/dashboard');
        }

        $this->view('auth.login', ['error' => 'اسم المستخدم أو كلمة المرور غير صحيحة']);
    }

    public function logout(): void {
        Auth::logout();
    }
}
