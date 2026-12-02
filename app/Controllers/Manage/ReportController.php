<?php

namespace App\Controllers\Manage;

use App\Services\ReportService;

/** FR-061 s.d. FR-067: laporan dengan filter periode, ekspor PDF & Excel. */
class ReportController extends ManageBaseController
{
    private function filters(): array
    {
        return [
            'type'     => array_key_exists((string) $this->request->getGet('type'), ReportService::TYPES) ? (string) $this->request->getGet('type') : 'sales',
            'from'     => (string) $this->request->getGet('from'),
            'to'       => (string) $this->request->getGet('to'),
            'event_id' => (int) $this->request->getGet('event_id'),
        ];
    }

    public function index()
    {
        $f = $this->filters();

        return $this->render('reports/index', [
            'title'  => 'Laporan',
            'f'      => $f,
            'report' => (new ReportService($this->orgId))->build($f['type'], $f),
            'types'  => ReportService::TYPES,
            'events' => $this->eventOptions(),
        ]);
    }

    public function export()
    {
        $f       = $this->filters();
        $service = new ReportService($this->orgId);
        $report  = $service->build($f['type'], $f);
        $scope   = $this->isAdmin ? 'Semua penyelenggara' : 'Organizer: ' . $this->user['name'];
        $name    = 'Laporan-' . str_replace(' ', '-', $report['title']) . '-' . date('Ymd-His');
        log_activity('report.export', "Ekspor laporan {$report['title']} ({$this->request->getGet('format')})");

        if ($this->request->getGet('format') === 'xlsx') {
            return $this->response->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', "attachment; filename=\"{$name}.xlsx\"")
                ->setBody($service->excel($report, $f, $scope));
        }

        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', "inline; filename=\"{$name}.pdf\"")
            ->setBody($service->pdf($report, $f, $scope));
    }
}
