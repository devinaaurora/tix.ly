<?php

namespace App\Controllers\Manage;

/** NFR-015 audit log aktivitas + log callback pembayaran. */
class LogController extends ManageBaseController
{
    public function index()
    {
        $tab = $this->request->getGet('tab') === 'payment' ? 'payment' : 'activity';
        $db  = db_connect();
        $rows = $tab === 'activity'
            ? $db->table('activity_logs a')->select('a.*, u.name, r.role_name')->join('users u', 'u.id = a.user_id', 'left')->join('roles r', 'r.id = u.role_id', 'left')->orderBy('a.id', 'DESC')->limit(300)->get()->getResultArray()
            : $db->table('payment_logs l')->select('l.*, p.payment_reference')->join('payments p', 'p.id = l.payment_id', 'left')->orderBy('l.id', 'DESC')->limit(300)->get()->getResultArray();

        return $this->render('logs/index', ['title' => 'Log Audit', 'tab' => $tab, 'rows' => $rows]);
    }
}
