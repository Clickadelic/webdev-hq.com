<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Inertia\Inertia;
use App\Models\Hyperlink;

class PageController extends Controller
{
	public function index()
	{
		$hyperlinkCount = Hyperlink::count('url');
		return Inertia::render('index', [
			'canRegister' => true,
			'hyperlinkCount' => $hyperlinkCount,
		]);
	}

	public function legalNotice()
	{
		return Inertia::render('legal/legal-notice');
	}

	public function disclaimer()
	{
		return Inertia::render('legal/disclaimer');
	}

	public function cookiePolicy()
	{
		return Inertia::render('legal/cookie-policy');
	}

	public function privatePolicy()
	{
		return Inertia::render('legal/privacy-policy');
	}

	public function termsOfService()
	{
		return Inertia::render('legal/terms-of-service');
	}

	public function chromeExtensions()
	{
		return Inertia::render('chrome-extensions/index');
	}

	public function newTabExtension()
	{
		return Inertia::render('chrome-extensions/new-tab-extension/index');
	}
	public function debuggerExtension()
	{
		return Inertia::render('chrome-extensions/debugger-extension/index');
	}
}
