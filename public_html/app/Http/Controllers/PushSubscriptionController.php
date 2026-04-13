<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PushSubscriptionController extends Controller
{
    public function salvar(Request $request)
    {
        $request->validate([
            'endpoint' => ['required', 'string', 'max:500'],
            'p256dh'   => ['required', 'string'],
            'auth'     => ['required', 'string'],
        ]);

        $usuarioId = auth()->id();

        DB::table('push_subscription')->updateOrInsert(
            ['usuario_id' => $usuarioId, 'endpoint' => substr($request->endpoint, 0, 500)],
            [
                'p256dh'     => $request->p256dh,
                'auth'       => $request->auth,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function remover(Request $request)
    {
        DB::table('push_subscription')
            ->where('usuario_id', auth()->id())
            ->where('endpoint', $request->endpoint)
            ->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Envia push para todos os usuários da empresa.
     */
    public static function enviarParaEmpresa(int $empresaId, string $titulo, string $corpo, string $url = '/'): void
    {
        $subs = DB::table('push_subscription as ps')
            ->join('usuario as u', 'u.id', '=', 'ps.usuario_id')
            ->join('usuario_empresa as ue', function ($j) use ($empresaId) {
                $j->on('ue.usuario_id', '=', 'u.id')
                  ->where('ue.empresa_id', $empresaId);
            })
            ->where('u.status', 'ativo')
            ->select('ps.endpoint', 'ps.p256dh', 'ps.auth')
            ->get();

        if ($subs->isEmpty()) return;

        $auth = [
            'VAPID' => [
                'subject'    => env('VAPID_SUBJECT', 'mailto:contato@erparts.com.br'),
                'publicKey'  => env('VAPID_PUBLIC_KEY'),
                'privateKey' => env('VAPID_PRIVATE_KEY'),
            ],
        ];

        $webPush = new \Minishlink\WebPush\WebPush($auth);

        $payload = json_encode([
            'title' => $titulo,
            'body'  => $corpo,
            'url'   => $url,
            'icon'  => '/icons/icon-192.png',
            'badge' => '/icons/icon-72.png',
        ]);

        foreach ($subs as $sub) {
            $subscription = \Minishlink\WebPush\Subscription::create([
                'endpoint' => $sub->endpoint,
                'keys'     => ['p256dh' => $sub->p256dh, 'auth' => $sub->auth],
            ]);
            $webPush->queueNotification($subscription, $payload);
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                DB::table('push_subscription')
                    ->where('endpoint', $report->getRequest()->getUri()->__toString())
                    ->delete();
            }
        }
    }
}
