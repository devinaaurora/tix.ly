<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Services\BookingService;

class HomeController extends BaseController
{
    public function index()
    {
        (new BookingService())->expireOverdue();

        $events     = new EventModel();
        $categories = db_connect()->query(
            "SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = c.id AND e.status = 'published' AND e.deleted_at IS NULL AND e.event_date >= CURDATE()) AS total
             FROM event_categories c WHERE c.deleted_at IS NULL ORDER BY c.id"
        )->getResultArray();

        return view('public/home', [
            'title'      => 'Tiket acara favoritmu',
            'featured'   => $events->published()->where('events.is_featured', 1)->orderBy('event_date')->findAll(3),
            'popular'    => $events->published()->orderBy('sold_total', 'DESC')->findAll(4),
            'latest'     => $events->published()->orderBy('events.created_at', 'DESC')->findAll(6),
            'upcoming'   => $events->published()->orderBy('events.event_date', 'ASC')->findAll(7),
            'categories' => $categories,
            'cities'     => array_column($events->published()->select('events.city')->distinct()->findAll(), 'city'),
        ]);
    }

    public function about()
    {
        return view('public/about', ['title' => 'Cara Kerja tix.ly']);
    }
}
