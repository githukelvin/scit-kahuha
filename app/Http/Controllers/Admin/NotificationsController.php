<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NotificationsController extends Controller
{
    public function index(): Response
    {
        $rows = DB::table('notifications')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        $userIds = $rows->pluck('notifiable_id')->unique()->all();
        $users = User::whereIn('id', $userIds)->get(['id', 'name', 'email', 'phone'])->keyBy('id');

        $notifications = $rows->map(function ($n) use ($users) {
            $user = $users->get($n->notifiable_id);
            $data = json_decode($n->data, true) ?? [];

            return [
                'id' => $n->id,
                'type' => class_basename($n->type),
                'recipient_name' => $user?->name ?? '—',
                'recipient_email' => $user?->email ?? '—',
                'recipient_phone' => $user?->phone ?? '—',
                'unit_code' => $data['unit_code'] ?? null,
                'semester' => $data['semester'] ?? null,
                'sms_payload' => $data['sms_payload'] ?? null,
                'email_subject' => $data['email_subject'] ?? null,
                'created_at' => $n->created_at,
                'read_at' => $n->read_at,
            ];
        });

        return Inertia::render('admin/notifications/index', [
            'notifications' => $notifications,
        ]);
    }
}
