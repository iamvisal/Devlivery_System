<?php

declare(strict_types=1);

namespace console\controllers;

use common\models\User;
use common\services\UserService;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Secure initial super-admin creation.
 *
 * Run after `php yii rbac/seed`:
 *   php yii admin/create
 * or non-interactively:
 *   php yii admin/create admin admin@example.com 'StrongPassw0rd!'
 */
class AdminController extends Controller
{
    public function actionCreate(?string $username = null, ?string $email = null, ?string $password = null): int
    {
        $username = $username ?: $this->prompt('Super admin username:', ['required' => true]);
        $email = $email ?: $this->prompt('Super admin email:', ['required' => true]);
        $password = $password ?: $this->prompt('Password (min 8 chars):', ['required' => true, 'echo' => false]);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->stderr("Invalid email address.\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }
        if (strlen($password) < 8) {
            $this->stderr("Password must be at least 8 characters.\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }
        if (User::findByUsername($username) !== null) {
            $this->stderr("Username already exists.\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }
        if (User::find()->andWhere(['email' => $email])->exists()) {
            $this->stderr("Email already exists.\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        try {
            $user = (new UserService())->create([
                'username' => $username,
                'email' => $email,
                'full_name' => 'Super Admin',
                'password' => $password,
            ], 'super_admin', $password);
        } catch (\Throwable $e) {
            $this->stderr('Failed: ' . $e->getMessage() . "\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout(sprintf(
            "Super admin created: #%d %s <%s>\n",
            $user->id,
            $user->username,
            $user->email,
        ), Console::FG_GREEN);
        return ExitCode::OK;
    }

    public function actionList(): int
    {
        $ids = \Yii::$app->authManager->getUserIdsByRole('super_admin');
        if ($ids === []) {
            $this->stdout("No super admins found.\n");
            return ExitCode::OK;
        }
        foreach ($ids as $id) {
            $user = User::findOne(['id' => $id]);
            if ($user !== null) {
                $this->stdout(sprintf("#%d %s <%s> %s\n", $user->id, $user->username, $user->email, $user->isActive() ? 'active' : 'inactive'));
            }
        }
        return ExitCode::OK;
    }
}
