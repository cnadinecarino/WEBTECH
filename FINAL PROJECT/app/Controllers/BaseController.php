<?php
namespace App\Controllers;

use CodeIgniter\Controller;

abstract class BaseController extends Controller
{
    protected $helpers = ['url', 'form', 'cafe'];

    protected function page(string $view, array $data, string $title)
    {
        return view('pos/layout', array_merge($data, [
            'bodyView' => $view, 'title' => $title, 'pageData' => $data,
            'currentUser' => cafe_user(), 'cafe' => config('Cafe'),
        ]));
    }

    protected function action(callable $callback, string $target, string $message)
    {
        try {
            $callback();
            return redirect()->to(site_url($target))->with('success', $message);
        } catch (\InvalidArgumentException $e) {
            $input = (array) $this->request->getPost();
            unset($input['password'], $input[config('Security')->tokenName]);
            session()->setFlashdata('_ci_old_input', ['get' => (array) $this->request->getGet(), 'post' => $input]);
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'CAFE!N operation failed: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'This change could not be saved. Please try again.');
        }
    }
}
