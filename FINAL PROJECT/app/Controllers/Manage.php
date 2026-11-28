<?php
namespace App\Controllers;

use App\Libraries\Fields;
use App\Services\UploadService;

class Manage extends BaseController
{
    private function row(string $table, int $id): array
    {
        return db_connect()->table($table)->where('id', $id)->get()->getRowArray()
            ?? throw new \InvalidArgumentException('This record no longer exists. Reload the list and try again.');
    }

    public function products()
    {
        $q = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('products');
        if ($q !== '') $builder->groupStart()->like('name', $q)->orLike('category', $q)->groupEnd();
        $id = (int) $this->request->getGet('edit');
        return $this->page('pos/products', [
            'products' => $builder->orderBy('is_active', 'DESC')->orderBy('category')->orderBy('name')->orderBy('price')->get()->getResultArray(),
            'editing' => $id ? db_connect()->table('products')->where('id', $id)->get()->getRowArray() : null,
            'q' => $q,
        ], 'Products & stock');
    }

    public function saveProduct(?int $id = null)
    {
        return $this->action(function () use ($id): void {
            $old = $id ? $this->row('products', $id) : null;
            $name = Fields::text($this->request->getPost('name'), 'Product name', 100);
            $price = Fields::cents($this->request->getPost('price'));
            if ($price < 1) throw new \InvalidArgumentException('Price must be greater than zero.');
            $category = Fields::text($this->request->getPost('category'), 'Category', 60);
            if (!in_array($category, ['Signature coffee', 'Classic coffee', 'Non-coffee', 'Refreshers', 'Croffles', 'Customs'], true)) {
                throw new \InvalidArgumentException('Select a valid category.');
            }
            $variant = Fields::text($this->request->getPost('variant'), 'Size / variant', 60, false);
            $duplicateBuilder = db_connect()->table('products')
                ->where('name', $name)->where('category', $category)->where('variant', $variant);
            if ($id) $duplicateBuilder->where('id !=', $id);
            if ($duplicateBuilder->countAllResults() > 0) {
                throw new \InvalidArgumentException('A product with the same name, category, and variant already exists.');
            }
            $data = [
                'name' => $name, 'price' => Fields::decimal($price), 'category' => $category,
                'variant' => $variant,
                'stock_quantity' => Fields::integer($this->request->getPost('stock_quantity'), 'Stock quantity'),
                'description' => Fields::text($this->request->getPost('description'), 'Description', 500, false),
                'is_active' => $this->request->getPost('is_active') ? 1 : 0,
            ];
            $uploads = new UploadService();
            $image = $uploads->prepare($this->request->getFile('image'), 'products');
            if ($image) $data['image'] = $image;
            try {
                $table = db_connect()->table('products');
                if ($id) $ok = $table->where('id', $id)->update($data);
                else { $data['created_at'] = date('Y-m-d H:i:s'); $ok = $table->insert($data); }
                if (!$ok) throw new \RuntimeException('Product save failed.');
            } catch (\Throwable $e) { $uploads->remove($image); throw $e; }
            if ($image) $uploads->remove($old['image'] ?? null);
        }, 'admin/products', $id ? 'Product updated.' : 'Product added.');
    }

    public function archiveProduct(int $id)
    {
        return $this->action(function () use ($id): void {
            $old = $this->row('products', $id);
            db_connect()->table('products')->where('id', $id)->update(['is_active' => (int) !$old['is_active']]);
        }, 'admin/products', 'Product status updated. Past sales are preserved.');
    }

    public function customers()
    {
        $q = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('customers');
        if ($q !== '') $builder->groupStart()->like('full_name', $q)->orLike('email', $q)->orLike('phone', $q)->groupEnd();
        $id = (int) $this->request->getGet('edit');
        return $this->page('pos/customers', [
            'customers' => $builder->orderBy('full_name')->get()->getResultArray(),
            'editing' => $id ? db_connect()->table('customers')->where('id', $id)->get()->getRowArray() : null,
            'q' => $q,
        ], 'Customers');
    }

    public function saveCustomer(?int $id = null)
    {
        return $this->action(function () use ($id): void {
            if ($id) $this->row('customers', $id);
            $email = Fields::text($this->request->getPost('email'), 'Email', 100);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Enter a valid customer email address.');
            $email = strtolower($email);
            $duplicateBuilder = db_connect()->table('customers')->where('email', $email);
            if ($id) $duplicateBuilder->where('id !=', $id);
            if ($duplicateBuilder->countAllResults() > 0) {
                throw new \InvalidArgumentException('A customer with this email address already exists.');
            }
            $phone = Fields::text($this->request->getPost('phone'), 'Phone', 20, false);
            if ($phone !== '' && !preg_match('/^[0-9+() .-]{5,20}$/D', $phone)) throw new \InvalidArgumentException('Enter a valid phone number.');
            $data = ['full_name' => Fields::text($this->request->getPost('full_name'), 'Full name', 100), 'email' => $email, 'phone' => $phone];
            $table = db_connect()->table('customers');
            if ($id) $table->where('id', $id)->update($data);
            else { $data['created_at'] = date('Y-m-d H:i:s'); $table->insert($data); }
        }, 'pos/customers', $id ? 'Customer updated.' : 'Customer added.');
    }

    public function deleteCustomer(int $id)
    {
        return $this->action(function () use ($id): void {
            $this->row('customers', $id);
            db_connect()->table('customers')->where('id', $id)->delete();
        }, 'pos/customers', 'Customer deleted. Existing sales remain in the history.');
    }

    public function users()
    {
        $id = (int) $this->request->getGet('edit');
        return $this->page('pos/users', [
            'users' => db_connect()->table('users')->select('id,username,full_name,avatar,role,is_active,created_at')->orderBy('full_name')->get()->getResultArray(),
            'editing' => $id ? db_connect()->table('users')->select('id,username,full_name,avatar,role,is_active,created_at')->where('id', $id)->get()->getRowArray() : null,
        ], 'Staff accounts');
    }

    public function saveUser(?int $id = null)
    {
        return $this->action(function () use ($id): void {
            $old = $id ? $this->row('users', $id) : null;
            $username = strtolower(Fields::text($this->request->getPost('username'), 'Username', 50));
            if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,49}$/D', $username)) throw new \InvalidArgumentException('Use a username with 3–50 letters, numbers, dots, dashes, or underscores.');
            $duplicate = db_connect()->table('users')->where('username', $username)->get()->getRowArray();
            if ($duplicate && (int) $duplicate['id'] !== $id) throw new \InvalidArgumentException('That username is already in use.');
            $role = (string) $this->request->getPost('role');
            if (!in_array($role, ['admin', 'staff'], true)) throw new \InvalidArgumentException('Select a valid staff role.');
            $active = $this->request->getPost('is_active') ? 1 : 0;
            $password = (string) $this->request->getPost('password');
            if ((!$id || $password !== '') && (strlen($password) < 10 || strlen($password) > 72)) throw new \InvalidArgumentException('Use a password between 10 and 72 characters.');
            if ($old && $old['role'] === 'admin' && (int) $old['is_active'] && ($role !== 'admin' || !$active)) {
                if (db_connect()->table('users')->where(['role' => 'admin', 'is_active' => 1])->countAllResults() <= 1) throw new \InvalidArgumentException('Keep at least one active administrator.');
            }
            if ($id === (int) cafe_user()['id'] && (!$active || $role !== 'admin')) throw new \InvalidArgumentException('Another administrator must change your role or deactivate your account.');
            $data = ['username' => $username, 'full_name' => Fields::text($this->request->getPost('full_name'), 'Full name', 100), 'role' => $role, 'is_active' => $active];
            if ($password !== '') $data['password'] = password_hash($password, PASSWORD_DEFAULT);
            $version = (int) ($old['auth_version'] ?? 0) + 1;
            $data['auth_version'] = $version;
            $uploads = new UploadService();
            $avatar = $uploads->prepare($this->request->getFile('avatar'), 'avatars');
            if ($avatar) $data['avatar'] = $avatar;
            try {
                $table = db_connect()->table('users');
                if ($id) $ok = $table->where('id', $id)->update($data);
                else { $data['created_at'] = date('Y-m-d H:i:s'); $ok = $table->insert($data); }
                if (!$ok) throw new \RuntimeException('Staff save failed.');
            } catch (\Throwable $e) { $uploads->remove($avatar); throw $e; }
            if ($avatar) $uploads->remove($old['avatar'] ?? null);
            if ($id === (int) session('user_id')) session()->set('auth_version', $version);
        }, 'admin/staff', $id ? 'Staff account updated.' : 'Staff account created.');
    }

    public function deleteUser(int $id)
    {
        return $this->action(function () use ($id): void {
            $user = $this->row('users', $id);
            if ($id === (int) cafe_user()['id']) throw new \InvalidArgumentException('You cannot delete the account you are signed in with.');
            if ($user['role'] === 'admin' && (int) $user['is_active'] && db_connect()->table('users')->where(['role' => 'admin', 'is_active' => 1])->countAllResults() <= 1) throw new \InvalidArgumentException('Keep at least one active administrator.');
            if (db_connect()->table('sales')->where('sold_by', $id)->countAllResults() > 0) throw new \InvalidArgumentException('This staff member has recorded sales. Deactivate the account instead to preserve the sales history.');
            db_connect()->table('users')->where('id', $id)->delete();
            (new UploadService())->remove($user['avatar']);
        }, 'admin/staff', 'Staff account deleted.');
    }
}
