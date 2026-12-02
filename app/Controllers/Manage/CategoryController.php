<?php

namespace App\Controllers\Manage;

use App\Models\EventCategoryModel;
use App\Models\EventModel;

/** FR-012: kategori acara (khusus Super Admin). */
class CategoryController extends ManageBaseController
{
    public function index()
    {
        $rows = db_connect()->query('SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = c.id AND e.deleted_at IS NULL) total FROM event_categories c WHERE c.deleted_at IS NULL ORDER BY c.id')->getResultArray();

        return $this->render('categories/index', ['title' => 'Kategori Acara', 'rows' => $rows]);
    }

    public function create()
    {
        if (! $this->validate($this->rules())) {
            return $this->failValidation();
        }
        (new EventCategoryModel())->insert($this->payload());

        return redirect()->back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->validate($this->rules($id))) {
            return $this->failValidation();
        }
        (new EventCategoryModel())->update($id, $this->payload());

        return redirect()->back()->with('success', 'Kategori diperbarui.');
    }

    public function delete(int $id)
    {
        if ((new EventModel())->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kategori masih dipakai acara, tidak dapat dihapus.');
        }
        (new EventCategoryModel())->delete($id);

        return redirect()->back()->with('success', 'Kategori dihapus.');
    }

    private function rules(int $id = 0): array
    {
        return ['category_name' => "required|max_length[80]|is_unique[event_categories.category_name,id,{$id}]", 'description' => 'permit_empty|max_length[255]', 'icon' => 'permit_empty|alpha_dash'];
    }

    private function payload(): array
    {
        $name = trim((string) $this->request->getPost('category_name'));

        return ['category_name' => $name, 'slug' => url_title($name, '-', true), 'description' => $this->request->getPost('description'), 'icon' => $this->request->getPost('icon') ?: 'tag'];
    }
}
