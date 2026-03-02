<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    use \App\Http\Responses\ApiResponse;

    public function push(Request $req)
    {
        $userId = Auth::id();
        $events = $req->input('events', []);
        $accepted = [];

        DB::transaction(function () use ($events, $userId, &$accepted) {
            foreach ($events as $e) {
                // нормализация
                $row = [
                    'id'         => $e['id'],
                    'user_id'    => $userId,
                    'device_id'  => $e['device_id'],
                    'seq'        => $e['seq'],
                    'ts_client'  => $e['ts_client'],
                    'dataset_id' => $e['dataset_id'] ?? null,
                    'type'       => $e['type'],
                    'payload'    => json_encode($e['payload'] ?? []),
                ];
                // upsert по id
                $ok = DB::table('events')->updateOrInsert(['id' => $row['id']], $row);
                if ($ok) $accepted[] = $row['id'];
            }
        });

        return $this->ok('OK', 'Success', ['accepted_ids' => $accepted]);
    }

    public function pull(Request $req)
    {
        $userId = Auth::id();
        $since = json_decode($req->query('since_clock', '{}'), true) ?: [];

        // берём события пользователя, у которых seq > since_clock[deviceId]
        $rows = DB::table('events')
            ->where('user_id', $userId)
            ->where(function ($q) use ($since) {
                // если since пуст — отдать всё.
                if (empty($since)) return;
                // иначе: для каждого устройства device_id, seq > value
                foreach ($since as $deviceId => $seq) {
                    $q->orWhere(function ($q2) use ($deviceId, $seq) {
                        $q2->where('device_id', $deviceId)->where('seq', '>', (int)$seq);
                    });
                }
                // и ещё: устройства, которых нет в since
                $q->orWhereNotIn('device_id', array_keys($since));
            })
            ->orderBy('ts_client')
            ->limit(5000)
            ->get();

        // clock = max seq по каждому device_id для user_id
        $clock = DB::table('events')
            ->select('device_id', DB::raw('MAX(seq) as max_seq'))
            ->where('user_id', $userId)
            ->groupBy('device_id')
            ->pluck('max_seq', 'device_id');

        $events = $rows->map(function ($r) {
            return [
                'id'        => $r->id,
                'user_id'    => (string)$r->user_id,
                'device_id'  => $r->device_id,
                'seq'       => (int)$r->seq,
                'ts_client'  => (int)$r->ts_client,
                'dataset_id' => $r->dataset_id,
                'type'      => $r->type,
                'payload'   => json_decode($r->payload, true) ?: new \stdClass(),
            ];
        })->values();

        return $this->ok('OK', 'Success', [
            'events' => $events,
            'clock'  => (object)$clock->toArray(),
        ]);
    }
}
