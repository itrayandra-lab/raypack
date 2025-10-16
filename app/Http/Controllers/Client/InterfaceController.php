<?php

namespace App\Http\Controllers\Client;

use App\Models\Posts;
use App\Models\PostCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Information;
use App\Models\Page;
use App\Models\PostTags;
use App\Models\User;
use App\Models\Video;

class InterfaceController extends Controller
{
    protected $datas;

    public function __construct(DataController $datas)
    {
        $this->datas = $datas;
    }

    static function pending() {
        return view('errors.pending');
    }


}