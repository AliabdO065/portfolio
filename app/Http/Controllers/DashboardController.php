<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Support\ContentRepository;

class DashboardController extends Controller
{
    public function index(ContentRepository $repo)
    {
        return $this->page('admin.dashboard', ['projects' => $repo->projects(false), 'messages' => ContactMessage::latest('id')->limit(4)->get()->toArray()], true);
    }
}
