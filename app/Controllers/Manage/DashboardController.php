<?php

namespace App\Controllers\Manage;

use App\Models\EventModel;
use App\Services\BookingService;
use App\Services\ReportService;

/** PRD 9.4: Dashboard Admin & Dashboard Organizer. */
class DashboardController extends ManageBaseController
{
    public function index()
    {
        (new BookingService())->expireOverdue();
        $stats = (new ReportService($this->orgId))->dashboard();

        $pendingApproval = $this->isAdmin
            ? (new EventModel())->detailed()->where('events.status', 'pending')->orderBy('events.created_at')->findAll()
            : [];
        $myEvents = $this->isAdmin ? [] : $this->events()->whereIn('events.status', ['draft', 'pending', 'published'])->orderBy('events.event_date')->findAll(6);

        return $this->render('dashboard', [
            'title'           => 'Dashboard',
            'stats'           => $stats,
            'pendingApproval' => $pendingApproval,
            'myEvents'        => $myEvents,
            'slides'          => $this->events()->whereIn('events.status', ['published', 'pending'])->where('events.event_date >=', date('Y-m-d'))->orderBy('sold_total', 'DESC')->findAll(7),
        ]);
    }
}
