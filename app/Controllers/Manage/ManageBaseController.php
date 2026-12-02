<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\EventModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Dasar area pengelola. Super Admin melihat semua data; Event Organizer
 * hanya data acara miliknya (otorisasi berbasis kepemilikan data, PRD 18).
 */
abstract class ManageBaseController extends BaseController
{
    protected array $user;
    protected bool $isAdmin;
    protected ?int $orgId;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->user    = (array) auth_user();
        $this->isAdmin = ($this->user['role'] ?? '') === 'admin';
        $this->orgId   = $this->isAdmin ? null : (int) $this->user['id'];
    }

    protected function events(): EventModel
    {
        $m = (new EventModel())->detailed();
        if ($this->orgId) {
            $m->where('events.organizer_id', $this->orgId);
        }

        return $m;
    }

    protected function ownedEvent(int $id): array
    {
        $e = $this->events()->where('events.id', $id)->first();
        if (! $e) {
            $this->notFound('Acara tidak ditemukan atau bukan milik Anda');
        }

        return $e;
    }

    protected function bookings(): BookingModel
    {
        $m = (new BookingModel())->detailed();
        if ($this->orgId) {
            $m->where('events.organizer_id', $this->orgId);
        }

        return $m;
    }

    protected function ownedBooking(string $code): array
    {
        $b = $this->bookings()->where('bookings.booking_code', $code)->first();
        if (! $b) {
            $this->notFound('Pesanan tidak ditemukan');
        }

        return $b;
    }

    /** Daftar acara (id => nama) untuk dropdown filter. */
    protected function eventOptions(): array
    {
        $m = (new EventModel())->select('id, event_name')->orderBy('event_date', 'DESC');
        if ($this->orgId) {
            $m->where('organizer_id', $this->orgId);
        }

        return array_column($m->findAll(), 'event_name', 'id');
    }

    protected function render(string $view, array $data = []): string
    {
        return view('manage/' . $view, $data + ['isAdmin' => $this->isAdmin]);
    }
}
