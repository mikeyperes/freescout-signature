<?php

namespace Modules\HexawebSignature\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SignatureController extends Controller
{
    // ─── User: My Signatures ─────────────────────────────────────────

    public function mySignatures()
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }

        $signatures = \DB::table('user_signatures')
            ->where('user_id', $user->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('hexawebsignature::my_signatures', compact('signatures'));
    }

    public function save(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }

        $id      = (int)$request->input('id', 0);
        $name    = trim($request->input('name') ?? '');
        $content = $request->input('content', '');

        if (!$name) {
            \Session::flash('flash_error_floating', 'Signature name is required.');
            return redirect()->route('hexaweb.signature.my');
        }

        $data = [
            'user_id'    => $user->id,
            'name'       => $name,
            'content'    => $content,
            'updated_at' => now(),
        ];

        if ($id) {
            // Verify ownership
            $existing = \DB::table('user_signatures')->where('id', $id)->where('user_id', $user->id)->first();
            if (!$existing) {
                \Session::flash('flash_error_floating', 'Signature not found.');
                return redirect()->route('hexaweb.signature.my');
            }
            \DB::table('user_signatures')->where('id', $id)->update($data);
            \Session::flash('flash_success_floating', 'Signature updated.');
        } else {
            // First signature for this user → set as default
            $count = \DB::table('user_signatures')->where('user_id', $user->id)->count();
            $data['is_default']  = $count === 0 ? 1 : 0;
            $data['sort_order']  = $count;
            $data['created_at']  = now();
            \DB::table('user_signatures')->insert($data);
            \Session::flash('flash_success_floating', 'Signature created.');
        }

        return redirect()->route('hexaweb.signature.my');
    }

    public function delete(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }

        $id  = (int)$request->input('id', 0);
        $sig = \DB::table('user_signatures')->where('id', $id)->where('user_id', $user->id)->first();

        if (!$sig) {
            \Session::flash('flash_error_floating', 'Signature not found.');
            return redirect()->route('hexaweb.signature.my');
        }

        \DB::table('user_signatures')->where('id', $id)->delete();

        // If deleted was default, promote the next one
        if ($sig->is_default) {
            $next = \DB::table('user_signatures')->where('user_id', $user->id)->orderBy('sort_order')->first();
            if ($next) {
                \DB::table('user_signatures')->where('id', $next->id)->update(['is_default' => 1]);
            }
        }

        \Session::flash('flash_success_floating', 'Signature deleted.');
        return redirect()->route('hexaweb.signature.my');
    }

    public function setDefault(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => 'error'], 403);
        }

        $id  = (int)$request->input('id', 0);
        $sig = \DB::table('user_signatures')->where('id', $id)->where('user_id', $user->id)->first();

        if (!$sig) {
            return response()->json(['status' => 'error', 'msg' => 'Not found']);
        }

        \DB::table('user_signatures')->where('user_id', $user->id)->update(['is_default' => 0]);
        \DB::table('user_signatures')->where('id', $id)->update(['is_default' => 1]);

        return response()->json(['status' => 'success']);
    }

    // ─── AJAX: list signatures for reply form ────────────────────────

    public function listForUser()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json([]);
        }

        $sigs = \DB::table('user_signatures')
            ->where('user_id', $user->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'content', 'is_default']);

        return response()->json($sigs);
    }

    // ─── Admin: Mailbox defaults ─────────────────────────────────────

    public function mailboxDefaults()
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $mailboxes = \App\Mailbox::orderBy('name')->get();

        // Build map of mailbox_id → default user signature id
        $defaults = [];
        foreach ($mailboxes as $mb) {
            $defaults[$mb->id] = \Option::get('signature.mailbox_default.' . $mb->id, null);
        }

        // Get all users with at least one signature, for the dropdowns
        $userIds = \DB::table('user_signatures')->distinct()->pluck('user_id');
        $users   = \App\User::whereIn('id', $userIds)->orderBy('first_name')->get();

        // Build per-user signature map
        $userSigs = [];
        foreach ($users as $u) {
            $userSigs[$u->id] = \DB::table('user_signatures')
                ->where('user_id', $u->id)
                ->orderBy('sort_order')
                ->get(['id', 'name'])
                ->all();
        }

        return view('hexawebsignature::mailbox_defaults', compact('mailboxes', 'defaults', 'users', 'userSigs'));
    }

    public function mailboxDefaultsSave(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $defaults = $request->input('defaults', []);
        foreach ($defaults as $mailboxId => $sigId) {
            $key = 'signature.mailbox_default.' . (int)$mailboxId;
            if ($sigId === '' || $sigId === null) {
                \Option::remove($key);
            } else {
                \Option::set($key, (int)$sigId);
            }
        }

        \Session::flash('flash_success_floating', 'Mailbox signature defaults saved.');
        return redirect()->route('hexaweb.signature.mailbox_defaults');
    }
}
