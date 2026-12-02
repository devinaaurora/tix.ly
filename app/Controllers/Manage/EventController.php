<?php

namespace App\Controllers\Manage;

use App\Libraries\AppSettings;
use App\Models\BookingModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;

/** FR-008 s.d. FR-015 + penugasan Ticket Officer. */
class EventController extends ManageBaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));
        $m      = $this->events()->orderBy('events.event_date', 'DESC');
        if (in_array($status, ['draft', 'pending', 'published', 'archived'], true)) {
            $m->where('events.status', $status);
        }
        if ($q !== '') {
            $m->like('events.event_name', $q);
        }

        $counts = [];
        foreach (['draft', 'pending', 'published', 'archived'] as $s) {
            $c = (new EventModel())->where('status', $s);
            if ($this->orgId) {
                $c->where('organizer_id', $this->orgId);
            }
            $counts[$s] = $c->countAllResults();
        }

        return $this->render('events/index', ['title' => 'Kelola Acara', 'events' => $m->findAll(), 'status' => $status, 'q' => $q, 'counts' => $counts]);
    }

    public function new()
    {
        return $this->render('events/form', ['title' => 'Tambah Acara', 'event' => null, 'categories' => (new EventCategoryModel())->findAll(), 'organizers' => $this->organizers()]);
    }

    public function create()
    {
        if (! $this->validate($this->rules(true))) {
            return $this->failValidation();
        }
        $data              = $this->payload();
        $data['slug']      = $this->uniqueSlug($data['event_name']);
        $data['status']    = 'draft';
        $data['poster']    = $this->storePoster();
        $id                = (new EventModel())->insert($data);
        log_activity('event.create', "Menambah acara {$data['event_name']}");

        return redirect()->to(manage_url("events/{$id}"))->with('success', 'Acara tersimpan sebagai draft. Tambahkan kategori tiket lalu ajukan publikasi.');
    }

    public function show(int $id)
    {
        $event   = $this->ownedEvent($id);
        $tickets = (new TicketCategoryModel())->where('event_id', $id)->orderBy('price')->findAll();
        foreach ($tickets as &$t) {
            $t['available'] = TicketCategoryModel::available($t);
            $t['state']     = TicketCategoryModel::saleState($t);
        }
        unset($t);

        $officers = db_connect()->table('event_officers eo')->select('eo.*, u.name, u.email')->join('users u', 'u.id = eo.officer_id')->where('eo.event_id', $id)->get()->getResultArray();
        $allOfficers = (new UserModel())->withRole()->where('roles.role_name', 'officer')->where('users.status', 'active')->findAll();

        return $this->render('events/show', [
            'title'       => $event['event_name'],
            'event'       => $event,
            'tickets'     => $tickets,
            'officers'    => $officers,
            'allOfficers' => array_filter($allOfficers, static fn ($o) => ! in_array($o['id'], array_column($officers, 'officer_id'), false)),
            'bookings'    => (new BookingModel())->where('event_id', $id)->orderBy('created_at', 'DESC')->findAll(8),
            'approval'    => (bool) AppSettings::get('require_approval', true),
        ]);
    }

    public function edit(int $id)
    {
        return $this->render('events/form', ['title' => 'Ubah Acara', 'event' => $this->ownedEvent($id), 'categories' => (new EventCategoryModel())->findAll(), 'organizers' => $this->organizers()]);
    }

    public function update(int $id)
    {
        $event = $this->ownedEvent($id);
        if (! $this->validate($this->rules(false))) {
            return $this->failValidation();
        }
        $data = $this->payload();
        if ($data['event_name'] !== $event['event_name']) {
            $data['slug'] = $this->uniqueSlug($data['event_name'], $id);
        }
        if ($poster = $this->storePoster()) {
            $data['poster'] = $poster;
            if ($event['poster'] && is_file(FCPATH . 'uploads/posters/' . $event['poster'])) {
                @unlink(FCPATH . 'uploads/posters/' . $event['poster']);
            }
        }
        (new EventModel())->update($id, $data);
        log_activity('event.update', "Mengubah acara {$data['event_name']}");

        return redirect()->to(manage_url("events/{$id}"))->with('success', 'Perubahan acara disimpan.');
    }

    /** FR-010: hapus bila belum ada transaksi; jika sudah, diarsipkan agar histori tetap utuh. */
    public function delete(int $id)
    {
        $event = $this->ownedEvent($id);
        $has   = (new BookingModel())->where('event_id', $id)->countAllResults() > 0;
        if ($has) {
            (new EventModel())->update($id, ['status' => 'archived']);
            log_activity('event.archive', "Mengarsipkan acara {$event['event_name']} (memiliki transaksi)");

            return redirect()->to(manage_url('events'))->with('success', 'Acara memiliki transaksi sehingga diarsipkan, bukan dihapus.');
        }
        (new EventModel())->delete($id); // soft delete
        log_activity('event.delete', "Menghapus acara {$event['event_name']}");

        return redirect()->to(manage_url('events'))->with('success', 'Acara dihapus.');
    }

    /** FR-015: alur status publikasi. */
    public function status(int $id)
    {
        $event  = $this->ownedEvent($id);
        $action = (string) $this->request->getPost('action');
        $hasTix = (new TicketCategoryModel())->where('event_id', $id)->countAllResults() > 0;

        $to = match (true) {
            $action === 'submit' && in_array($event['status'], ['draft'], true)               => ($this->isAdmin || ! AppSettings::get('require_approval', true)) ? 'published' : 'pending',
            $action === 'publish' && $this->isAdmin && in_array($event['status'], ['draft', 'pending', 'archived'], true) => 'published',
            $action === 'reject' && $this->isAdmin && $event['status'] === 'pending'          => 'draft',
            $action === 'unpublish' && $event['status'] === 'published'                       => 'draft',
            $action === 'archive' && $event['status'] !== 'archived'                          => 'archived',
            $action === 'feature' && $this->isAdmin                                           => $event['status'],
            default                                                                           => null,
        };
        if ($to === null) {
            return redirect()->back()->with('error', 'Perubahan status tidak diizinkan.');
        }
        if (in_array($to, ['pending', 'published'], true) && ! $hasTix) {
            return redirect()->back()->with('error', 'Tambahkan minimal satu kategori tiket sebelum dipublikasikan.');
        }
        $data = ['status' => $to];
        if ($action === 'feature') {
            $data['is_featured'] = $event['is_featured'] ? 0 : 1;
        }
        (new EventModel())->update($id, $data);
        log_activity('event.status', "Status acara {$event['event_name']}: {$event['status']} -> {$to} ({$action})");

        $msg = [
            'pending'   => 'Acara diajukan dan menunggu persetujuan admin.',
            'published' => 'Acara tayang dan dapat dipesan pelanggan.',
            'draft'     => $action === 'reject' ? 'Pengajuan dikembalikan ke draft.' : 'Acara diturunkan menjadi draft.',
            'archived'  => 'Acara diarsipkan.',
        ][$to];
        if ($action === 'feature') {
            $msg = $data['is_featured'] ? 'Acara ditandai unggulan di beranda.' : 'Tanda unggulan dilepas.';
        }

        return redirect()->back()->with('success', $msg);
    }

    public function assignOfficer(int $id)
    {
        $this->ownedEvent($id);
        $officerId = (int) $this->request->getPost('officer_id');
        $officer   = (new UserModel())->withRole()->where('users.id', $officerId)->where('roles.role_name', 'officer')->first();
        if (! $officer) {
            return redirect()->back()->with('error', 'Pilih petugas yang valid.');
        }
        $m = new EventOfficerModel();
        if (! $m->where(['event_id' => $id, 'officer_id' => $officerId])->first()) {
            $m->insert(['event_id' => $id, 'officer_id' => $officerId, 'assigned_at' => date('Y-m-d H:i:s')]);
            log_activity('event.officer', "Menugaskan {$officer['name']} ke acara #{$id}");
        }

        return redirect()->back()->with('success', "{$officer['name']} ditugaskan sebagai Ticket Officer.");
    }

    public function removeOfficer(int $id, int $officerId)
    {
        $this->ownedEvent($id);
        (new EventOfficerModel())->where(['event_id' => $id, 'officer_id' => $officerId])->delete();

        return redirect()->back()->with('success', 'Penugasan petugas dicabut.');
    }

    // ------------------------------------------------------------------

    private function organizers(): array
    {
        return $this->isAdmin ? (new UserModel())->withRole()->whereIn('roles.role_name', ['organizer', 'admin'])->orderBy('users.name')->findAll() : [];
    }

    private function rules(bool $creating): array
    {
        return [
            'event_name'  => 'required|min_length[5]|max_length[150]',
            'category_id' => 'required|is_not_unique[event_categories.id]',
            'description' => 'required|min_length[20]',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
            'end_time'    => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
            'venue'       => 'required|max_length[150]',
            'city'        => 'required|max_length[80]',
            'address'     => 'required|max_length[255]',
            // Validasi upload: hanya gambar, MIME diperiksa, maks 2 MB
            'poster'      => 'is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]|max_size[poster,2048]',
        ];
    }

    private function payload(): array
    {
        $p = $this->request->getPost();
        $d = [
            'event_name'  => trim($p['event_name']),
            'category_id' => (int) $p['category_id'],
            'description' => trim($p['description']),
            'event_date'  => $p['event_date'],
            'start_time'  => $p['start_time'],
            'end_time'    => $p['end_time'],
            'venue'       => trim($p['venue']),
            'city'        => trim($p['city']),
            'address'     => trim($p['address']),
        ];
        $d['organizer_id'] = $this->isAdmin && ! empty($p['organizer_id']) ? (int) $p['organizer_id'] : (int) $this->user['id'];

        return $d;
    }

    /** Nama file acak, disimpan di public/uploads/posters (bukan executable). */
    private function storePoster(): ?string
    {
        $file = $this->request->getFile('poster');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $name = $file->getRandomName();
        $file->move(FCPATH . 'uploads/posters', $name);

        return $name;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = url_title($name, '-', true) ?: 'acara';
        $slug = $base;
        $i    = 2;
        while (true) {
            $q = (new EventModel())->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
