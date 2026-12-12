<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;

class MessageController extends Controller
{
    public function index()
    {
        return $this->page('admin.messages', ['messages' => ContactMessage::orderBy('is_read')->latest('id')->get()->toArray()], true);
    }

    public function read(ContactMessage $message)
    {
        $message->update(['is_read' => true]);

        return $this->success('/admin/messages');
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return $this->success('/admin/messages', __('اتحذفت الرسالة.'));
    }
}
