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
    public function edit(Request $request)
    {
        $event = $request->integer('event') ? Concert::query()->find($request->integer('event')) : null;
        $fresh = $request->boolean('baru');
        $template = $fresh ? null : (InvitationTemplate::query()->find($request->integer('id'))
            ?? ($event ? Invitations::templateFor($event) : null)
            ?? InvitationTemplate::query()->where('key', 'umum-1')->first());

        $form = $template ? $template->only(['occasion', 'name', 'greeting', 'title', 'body', 'closing', 'button']) : [
            'occasion' => 'umum', 'name' => '', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
            'body' => '<p style="text-align: center;"><strong>' . Invitations::MARKER . '</strong></p>', 'closing' => '', 'button' => 'Lihat acara',
        ];

        return view('admin.invitations.template', [
            'theme' => Concert::adminTheme(),
            'event' => $event,
            'template' => $template,
            'form' => $form,
            'groups' => Invitations::grouped(),
        ]);
    }

    public function store(Request $request)
    {
        $t = InvitationTemplate::query()->create($this->validated($request));

        return redirect()->route('admin.invitation-templates', $this->query($request, $t))->with('status', __('Template tersimpan.'));
    }

    public function update(Request $request, InvitationTemplate $template)
    {
        $template->forceFill($this->validated($request))->save();

        return redirect()->route('admin.invitation-templates', $this->query($request, $template))->with('status', __('Template tersimpan.'));
    }

    public function destroy(Request $request, InvitationTemplate $template)
    {
        if ($template->isDefault()) {
            return back()->withErrors(['template' => __('Template bawaan tidak bisa dihapus.')]);
        }
        Concert::query()->where('invitation_template_id', $template->id)->update(['invitation_template_id' => null]);
        $template->delete();

        return redirect()->route('admin.invitation-templates', array_filter(['event' => $request->integer('event') ?: null]))->with('status', __('Template dihapus.'));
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

    private function query(Request $request, InvitationTemplate $t): array
    {
        return array_filter(['id' => $t->id, 'event' => $request->integer('event') ?: null]);
    }
}
