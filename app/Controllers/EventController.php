<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;

/**
 * FR-016 daftar acara, FR-017 pencarian & filter, FR-026 detail acara, FR-023 sisa tiket.
 */
class EventController extends BaseController
{
    public function index()
    {
        $f = [
            'q'        => trim((string) $this->request->getGet('q')),
            'category' => (string) $this->request->getGet('category'),
            'city'     => (string) $this->request->getGet('city'),
            'when'     => (string) $this->request->getGet('when'),
            'sort'     => (string) ($this->request->getGet('sort') ?: 'date'),
        ];

        $m = (new EventModel())->published();
        if ($f['q'] !== '') {
            $m->groupStart()->like('events.event_name', $f['q'])->orLike('events.venue', $f['q'])->orLike('events.city', $f['q'])->groupEnd();
        }
        if ($f['category'] !== '') {
            $m->where('event_categories.slug', $f['category']);
        }
        if ($f['city'] !== '') {
            $m->where('events.city', $f['city']);
        }
        if ($f['when'] === 'week') {
            $m->where('events.event_date <=', date('Y-m-d', strtotime('+7 days')));
        } elseif ($f['when'] === 'month') {
            $m->where('events.event_date <=', date('Y-m-d', strtotime('+30 days')));
        }
        match ($f['sort']) {
            'cheap'   => $m->orderBy('min_price', 'ASC'),
            'popular' => $m->orderBy('sold_total', 'DESC'),
            default   => $m->orderBy('events.event_date', 'ASC'),
        };

        $events = $m->paginate(9);

        return view('public/events', [
            'title'      => 'Jelajahi Acara',
            'events'     => $events,
            'pager'      => $m->pager,
            'filters'    => $f,
            'categories' => (new EventCategoryModel())->findAll(),
            'cities'     => array_column((new EventModel())->published()->select('events.city')->distinct()->orderBy('events.city')->findAll(), 'city'),
        ]);
    }

    public function show(string $slug)
    {
        (new BookingService())->expireOverdue();
        $event = (new EventModel())->detailed()->where('events.slug', $slug)->first();
        // Event draft hanya bisa dilihat pemilik/admin (pratinjau)
        $canPreview = $event && (is_role('admin') || (is_role('organizer') && (int) $event['organizer_id'] === (int) auth_user('id')));
        if (! $event || ($event['status'] !== 'published' && ! $canPreview)) {
            $this->notFound('Acara tidak ditemukan');
        }

        $tickets = (new TicketCategoryModel())->where('event_id', $event['id'])->orderBy('price', 'ASC')->findAll();
        foreach ($tickets as &$t) {
            $t['available'] = TicketCategoryModel::available($t);
            $t['state']     = TicketCategoryModel::saleState($t);
        }
        unset($t);

        $related = (new EventModel())->published()->where('events.category_id', $event['category_id'])->where('events.id !=', $event['id'])->findAll(3);

        return view('public/event_detail', [
            'title'   => $event['event_name'],
            'event'   => $event,
            'tickets' => $tickets,
            'related' => $related,
            'isPast'  => $event['event_date'] < date('Y-m-d'),
        ]);
    }
}
