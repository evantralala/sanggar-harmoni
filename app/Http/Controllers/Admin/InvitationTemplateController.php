<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\InvitationTemplate;
use App\Support\Invitations;
use App\Support\RichText;
use Illuminate\Http\Request;

class InvitationTemplateController extends Controller
{
    public function store(Request $request)
    {
        $t = InvitationTemplate::query()->create($this->validated($request));
        $event = $this->event($request);
        if ($event) $event->forceFill(['invitation_template_id' => $t->id])->save();

        return $this->back($event)->with('status', __('Template tersimpan.'));
    }

    public function update(Request $request, InvitationTemplate $template)
    {
        $template->forceFill($this->validated($request))->save();

        return $this->back($this->event($request))->with('status', __('Template tersimpan.'));
    }

    public function destroy(Request $request, InvitationTemplate $template)
    {
        if ($template->isDefault()) {
            return back()->withErrors(['template' => __('Template bawaan tidak bisa dihapus.')]);
        }
        Concert::query()->where('invitation_template_id', $template->id)->update(['invitation_template_id' => null]);
        $template->delete();

        return $this->back($this->event($request))->with('status', __('Template dihapus.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'occasion' => ['required', 'in:' . implode(',', array_keys(Invitations::OCCASIONS))],
            'name' => ['required', 'string', 'max:80'],
            'greeting' => ['nullable', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:60000'],
            'closing' => ['nullable', 'string', 'max:300'],
            'button' => ['nullable', 'string', 'max:40'],
        ], [
            'name.required' => __('Isi nama template.'),
        ]);

        $line = fn ($v, int $max) => trim(mb_substr(preg_replace('/[ \t]+/', ' ', strip_tags((string) $v)), 0, $max));

        return [
            'occasion' => $data['occasion'],
            'name' => $line($data['name'], 80),
            'greeting' => $line($data['greeting'] ?? '', 120),
            'title' => $line($data['title'] ?? '', 120),
            'body' => RichText::clean($data['body'] ?? '', 20000),
            'closing' => trim(mb_substr(str_replace("\r\n", "\n", strip_tags((string) ($data['closing'] ?? ''))), 0, 300)),
            'button' => $line($data['button'] ?? '', 40),
        ];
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
