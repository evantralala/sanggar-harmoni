<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\InvitationTemplate;
use Illuminate\Http\Request;

class InvitationTemplateController extends Controller
{
    public function destroy(Request $request, InvitationTemplate $template)
    {
        if ($template->isDefault()) {
            return back()->withErrors(['template' => __('Template bawaan tidak bisa dihapus.')]);
        }
        Concert::query()->where('invitation_template_id', $template->id)->update(['invitation_template_id' => null]);
        $template->delete();

        return $this->back($this->event($request))->with('status', __('Template dihapus.'));
    }

    private function event(Request $request): ?Concert
    {
        return $request->integer('event') ? Concert::query()->find($request->integer('event')) : null;
    }

    private function back(?Concert $event)
    {
        return $event ? redirect()->to(route('admin.invitations', $event) . '#template') : redirect()->route('admin.events');
    }
}
