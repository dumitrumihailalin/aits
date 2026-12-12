<?php

namespace App\Filters;

use App\Libraries\MemberSchema;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    /** Admin areas a "member" may use (path prefixes after "admin/"). */
    public const MEMBER_AREAS = ['dashboard', 'products', 'module', 'features', 'invoices', 'profile'];

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // Not logged in at all
        if (! $session->get('isLoggedIn')) {
            return redirect()->to(base_url('admin/login'))
                             ->with('error', 'Please log in to access the admin area.');
        }

        $role = $session->get('role');

        // Logged in but not staff
        if (! in_array($role, ['admin', 'member'], true)) {
            return redirect()->to(base_url('/'))
                             ->with('error', 'Access denied.');
        }

        MemberSchema::ensure();

        if ($role === 'member') {
            // Deactivated while logged in
            $user = \Config\Database::connect()->table('users')
                ->select('is_active')->where('id', $session->get('user_id'))->get()->getRow();
            if (! $user || (isset($user->is_active) && ! (int) $user->is_active)) {
                $session->destroy();

                return redirect()->to(base_url('admin/login'));
            }

            if (! self::memberCan(uri_string())) {
                return redirect()->to(base_url('admin/dashboard'))
                                 ->with('error', 'Access denied.');
            }
        }
    }

    public static function memberCan(string $path): bool
    {
        $path = trim($path, '/');
        if ($path === 'admin') {
            return true;
        }
        foreach (self::MEMBER_AREAS as $area) {
            if ($path === "admin/{$area}" || str_starts_with($path, "admin/{$area}/")) {
                return true;
            }
        }

        return false;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // nothing needed after
    }
}
