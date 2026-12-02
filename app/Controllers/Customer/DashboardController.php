<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Services\BookingService;

class DashboardController extends BaseController
{
    public function index()
    {
        (new BookingService())->expireOverdue();
        $uid = auth_user('id');

        $upcoming = (new ETicketModel())->detailed()->where('bookings.user_id', $uid)->where('bookings.status', 'paid')
            ->where('e_tickets.status', 'valid')->where('events.event_date >=', date('Y-m-d'))->orderBy('events.event_date')->findAll();

        // Kelompokkan tiket per acara
        $byEvent = [];
        foreach ($upcoming as $t) {
            $byEvent[$t['event_id']]['event']     = $t;
            $byEvent[$t['event_id']]['tickets'][] = $t;
        }

        $db = db_connect();

        return view('customer/dashboard', [
            'title'    => 'Dashboard',
            'byEvent'  => $byEvent,
            'pending'  => (new BookingModel())->detailed()->where('bookings.user_id', $uid)->where('bookings.status', 'pending')->orderBy('bookings.expired_at')->findAll(),
            'recent'   => (new BookingModel())->detailed()->where('bookings.user_id', $uid)->orderBy('bookings.created_at', 'DESC')->findAll(5),
            'stats'    => [
                'tickets'  => $db->table('e_tickets t')->join('booking_items bi', 'bi.id=t.booking_item_id')->join('bookings b', 'b.id=bi.booking_id')->where('b.user_id', $uid)->where('t.status !=', 'cancelled')->countAllResults(),
                'attended' => $db->table('e_tickets t')->join('booking_items bi', 'bi.id=t.booking_item_id')->join('bookings b', 'b.id=bi.booking_id')->where('b.user_id', $uid)->where('t.status', 'used')->countAllResults(),
                'spent'    => (float) ($db->table('bookings')->selectSum('total_amount')->where('user_id', $uid)->where('status', 'paid')->get()->getRow()->total_amount ?? 0),
            ],
            'suggest'  => (new EventModel())->published()->orderBy('events.event_date')->findAll(3),
        ]);
    }
}
