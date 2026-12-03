<?php

namespace App\Controllers\Admin;

use App\Models\VisitModel;
use CodeIgniter\HTTP\UserAgent;

class Visits extends BaseAdmin
{
    private const PER_PAGE = 50;

    public function index()
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('visits')) {
            return redirect()->to(base_url('admin/dashboard'));
        }

        $view    = $this->request->getGet('view') === 'unique' ? 'unique' : 'all';
        $period  = in_array($this->request->getGet('period'), ['today', '7d', '30d'], true) ? $this->request->getGet('period') : 'all';
        $source  = trim((string) $this->request->getGet('source'));
        $page    = trim((string) $this->request->getGet('page'));
        $visitor = preg_match('/^[a-f0-9]{64}$/', (string) $this->request->getGet('visitor')) ? $this->request->getGet('visitor') : '';
        $p       = max(1, (int) $this->request->getGet('p'));

        $model   = model(VisitModel::class);
        $builder = $db->table('visits');
        $this->applyFilters($builder, $model, $period, $source, $page, $visitor);

        if ($view === 'unique') {
            $countBuilder = clone $builder;
            $total = (int) $countBuilder->select('COUNT(DISTINCT ip_hash) AS n', false)->get()->getRow()->n;
            $rows  = $builder
                ->select('ip_hash, COUNT(*) AS vizite, COUNT(DISTINCT page) AS pagini, MIN(created_at) AS first_seen, MAX(created_at) AS last_seen, MAX(user_agent) AS user_agent', false)
                ->groupBy('ip_hash')
                ->orderBy('last_seen', 'DESC')
                ->limit(self::PER_PAGE, ($p - 1) * self::PER_PAGE)
                ->get()->getResultArray();
        } else {
            $total = (clone $builder)->countAllResults();
            $rows  = $builder
                ->select('id, ip_hash, page, referrer, user_agent, created_at')
                ->orderBy('id', 'DESC')
                ->limit(self::PER_PAGE, ($p - 1) * self::PER_PAGE)
                ->get()->getResultArray();
            foreach ($rows as &$r) {
                $r['source'] = VisitModel::sourceName(VisitModel::hostOf((string) $r['referrer']), true);
            }
            unset($r);
        }

        foreach ($rows as &$r) {
            $r['device'] = $this->describeAgent((string) $r['user_agent']);
        }
        unset($r);

        $filters = array_filter(compact('view', 'period', 'source', 'page', 'visitor'), static fn ($v) => $v !== '' && $v !== 'all');

        return view('admin/visits/index', $this->sharedData([
            'title'     => 'Visits',
            'activeNav' => 'visits',
            'stats'     => $model->stats(),
            'rows'      => $rows,
            'total'     => $total,
            'p'         => $p,
            'pages'     => max(1, (int) ceil($total / self::PER_PAGE)),
            'filters'   => $filters,
            'view'      => $view,
            'period'    => $period,
            'source'    => $source,
            'page'      => $page,
            'visitor'   => $visitor,
            'sources'   => $model->sources(3650, 50),
        ]));
    }

    /** Deletes one visit. */
    public function delete(int $id)
    {
        \Config\Database::connect()->table('visits')->where('id', $id)->delete();

        return redirect()->back()->with('success', 'Visit deleted.');
    }

    /** Deletes every visit of one visitor (ip hash). */
    public function deleteVisitor(string $hash)
    {
        if (preg_match('/^[a-f0-9]{64}$/', $hash)) {
            $db = \Config\Database::connect();
            $db->table('visits')->where('ip_hash', $hash)->delete();
            $n = $db->affectedRows();
        }

        return redirect()->to(base_url('admin/visits'))->with('success', ($n ?? 0) . ' visits of this visitor deleted.');
    }

    /**
     * Deletes all visits matching the filters in the query string
     * (period, source, page, visitor). Without filters it deletes everything.
     */
    public function deleteFiltered()
    {
        $period  = in_array($this->request->getGet('period'), ['today', '7d', '30d'], true) ? $this->request->getGet('period') : 'all';
        $source  = trim((string) $this->request->getGet('source'));
        $page    = trim((string) $this->request->getGet('page'));
        $visitor = preg_match('/^[a-f0-9]{64}$/', (string) $this->request->getGet('visitor')) ? $this->request->getGet('visitor') : '';

        $db      = \Config\Database::connect();
        $builder = $db->table('visits');
        $this->applyFilters($builder, model(VisitModel::class), $period, $source, $page, $visitor);

        $hasFilter = $period !== 'all' || $source !== '' || $page !== '' || $visitor !== '';
        if ($hasFilter) {
            $builder->delete();
            $n = $db->affectedRows();
        } else {
            $n = $db->table('visits')->countAllResults();
            $db->table('visits')->truncate();
        }

        return redirect()->to(base_url('admin/visits'))->with('success', $n . ' visits deleted.');
    }

    private function applyFilters($builder, VisitModel $model, string $period, string $source, string $page, string $visitor): void
    {
        $since = match ($period) {
            'today' => date('Y-m-d 00:00:00'),
            '7d'    => date('Y-m-d 00:00:00', strtotime('-6 days')),
            '30d'   => date('Y-m-d 00:00:00', strtotime('-29 days')),
            default => null,
        };
        if ($since) {
            $builder->where('created_at >=', $since);
        }
        if ($page !== '') {
            $builder->where('page', $page);
        }
        if ($visitor !== '') {
            $builder->where('ip_hash', $visitor);
        }
        if ($source === 'Direct') {
            $builder->groupStart()->where('referrer', null)->orWhere('referrer', '')->groupEnd();
        } elseif ($source !== '') {
            $hosts = $model->rawHostsForSource($source) ?: ['__none__'];
            // The column is an SQL expression (not escaped), so the host values
            // must be quoted by hand — whereIn(..., false) left them unquoted.
            $db     = \Config\Database::connect();
            $quoted = implode(', ', array_map(static fn ($h) => $db->escape((string) $h), $hosts));
            $builder->where("SUBSTRING_INDEX(SUBSTRING_INDEX(referrer, '/', 3), '/', -1) IN ({$quoted})", null, false);
        }
    }

    private function describeAgent(string $ua): string
    {
        if ($ua === '') {
            return '—';
        }
        $agent = new UserAgent();
        $agent->parse($ua);
        $browser  = $agent->getBrowser() ?: ($agent->isRobot() ? $agent->getRobot() : 'Unknown');
        $platform = $agent->getPlatform() ?: '';
        $type     = $agent->isMobile() ? 'Mobile' : 'Desktop';

        return trim($browser . ' · ' . ($platform !== '' ? $platform . ' · ' : '') . $type);
    }
}
