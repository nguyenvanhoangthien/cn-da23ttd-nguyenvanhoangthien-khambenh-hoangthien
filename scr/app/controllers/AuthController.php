<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/BacSiModel.php';

class AuthController extends Controller
{
    private ?UserModel $users = null;

    public function login(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $this->redirectByRole((string)($_SESSION['role'] ?? ''));
        }

        $data = [
            'error' => $this->queryString('error'),
            'success' => $this->queryString('success'),
            'logout' => $this->queryString('logout'),
        ];

        if ($this->isPost()) {
            $username = trim($this->postString('username'));
            $password = $this->postString('password');
            if ($username === '' || $password === '') {
                $data['error'] = '1';
            } else {
                $user = $this->userModel()->findByCredentials($username, $password);
                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['fullname'] = $user['fullname'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['email'] = $user['email'];
                    try {
                        $this->userModel()->updateLastLogin((int)$user['id']);
                    } catch (RuntimeException $exception) {
                        error_log($exception->getMessage());
                    }
                    $this->redirectByRole((string)$user['role']);
                }
                $data['error'] = '1';
            }
        }

        $this->renderOnly('auth/login', $data);
    }

    public function register(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/CN/register.html');
        }

        $password = $this->postString('password');
        $confirm = $this->postString('confirm_password');
        if ($password !== $confirm) {
            $this->redirect('/CN/register.html?error=password_mismatch');
        }
        if (strlen($password) < 6) {
            $this->redirect('/CN/register.html?error=short_password');
        }

        $username = trim($this->postString('username'));
        $email = trim($this->postString('email'));
        $roleValue = $this->postString('role');
        $role = in_array($roleValue, ['benhnhan', 'bacsi'], true)
            ? $roleValue
            : 'benhnhan';

        try {
            if ($this->userModel()->existsByUsernameOrEmail($username, $email)) {
                $this->redirect('/CN/register.html?error=exists');
            }

            $newId = $this->userModel()->create([
                'username' => $username,
                'password' => $password,
                'email' => $email,
                'fullname' => trim($this->postString('fullname')),
                'phone' => trim($this->postString('phone')),
                'gender' => $this->postString('gender') ?: 'Nam',
                'ngaysinh' => $this->postString('ngaysinh'),
                'role' => $role,
            ]);

            if ($role === 'bacsi') {
                (new BacSiModel())->createForUser($newId);
            }
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            $this->redirect('/CN/register.html?error=db');
        }

        $this->redirect('/CN/login.php?success=1');
    }

    public function logout(): void
    {
        session_destroy();
        $this->redirect('/CN/login.php?logout=1');
    }

    private function userModel(): UserModel
    {
        if ($this->users === null) {
            $this->users = new UserModel();
        }
        return $this->users;
    }

    private function queryString(string $key): string
    {
        return isset($_GET[$key]) && is_string($_GET[$key])
            ? $_GET[$key]
            : '';
    }

    private function postString(string $key): string
    {
        return isset($_POST[$key]) && is_string($_POST[$key])
            ? $_POST[$key]
            : '';
    }

    private function redirectByRole(string $role): void
    {
        switch ($role) {
            case 'admin':
                $this->redirect('/CN/admin/index.php');
            case 'bacsi':
                $this->redirect('/CN/bacsi/index.php');
            default:
                $this->redirect('/CN/index.php');
        }
    }
}
