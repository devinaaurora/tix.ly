<?php

namespace App\Controllers\Manage;

use App\Models\BookingItemModel;
use App\Models\TicketCategoryModel;

/** FR-018 s.d. FR-025 */
class TicketCategoryController extends ManageBaseController
{
    public function create(int $eventId)
    {
        $event = $this->ownedEvent($eventId);
        if (! $this->validate($this->rules())) {
            return $this->failValidation();
        }
        $data             = $this->payload();
        $data['event_id'] = $eventId;
        (new TicketCategoryModel())->insert($data);
        log_activity('ticket.create', "Menambah kategori tiket {$data['ticket_name']} untuk {$event['event_name']}");

        return redirect()->to(manage_url("events/{$eventId}"))->with('success', "Kategori tiket {$data['ticket_name']} ditambahkan.");
    }

    public function update(int $id)
    {
        $t = $this->owned($id);
        if (! $this->validate($this->rules())) {
            return $this->failValidation();
        }
        $data = $this->payload();
        // Kuota tidak boleh lebih kecil dari tiket yang sudah terjual + direservasi
        $min = (int) $t['sold_qty'] + (int) $t['reserved_qty'];
        if ($data['quota'] < $min) {
            return redirect()->back()->withInput()->with('error', "Kuota minimal {$min} (sudah terjual/direservasi).");
        }
        (new TicketCategoryModel())->update($id, $data);
        log_activity('ticket.update', "Mengubah kategori tiket {$data['ticket_name']}");

        return redirect()->to(manage_url("events/{$t['event_id']}"))->with('success', 'Kategori tiket diperbarui.');
    }

    public function delete(int $id)
    {
        $t = $this->owned($id);
        if ((new BookingItemModel())->where('ticket_category_id', $id)->countAllResults() > 0) {
            (new TicketCategoryModel())->update($id, ['status' => 'inactive']);

            return redirect()->back()->with('success', 'Kategori sudah memiliki transaksi sehingga dinonaktifkan.');
        }
        (new TicketCategoryModel())->delete($id);

        return redirect()->back()->with('success', 'Kategori tiket dihapus.');
    }

    private function owned(int $id): array
    {
        $t = (new TicketCategoryModel())->find($id);
        if (! $t) {
            $this->notFound();
        }
        $this->ownedEvent((int) $t['event_id']);

        return $t;
    }

    private function rules(): array
    {
        return [
            'ticket_name'   => 'required|max_length[80]',
            'price'         => 'required|numeric|greater_than_equal_to[0]',
            'quota'         => 'required|is_natural_no_zero',
            'max_per_order' => 'required|is_natural_no_zero|less_than_equal_to[20]',
            'sale_start'    => 'required',
            'sale_end'      => 'required',
            'status'        => 'required|in_list[active,inactive]',
        ];
    }

    private function payload(): array
    {
        $p     = $this->request->getPost();
        $start = date('Y-m-d H:i:s', strtotime($p['sale_start']));
        $end   = date('Y-m-d H:i:s', strtotime($p['sale_end']));
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }

        return [
            'ticket_name'   => trim($p['ticket_name']),
            'description'   => trim($p['description'] ?? ''),
            'price'         => (float) $p['price'],
            'quota'         => (int) $p['quota'],
            'max_per_order' => (int) $p['max_per_order'],
            'sale_start'    => $start,
            'sale_end'      => $end,
            'status'        => $p['status'],
        ];
    }
}
