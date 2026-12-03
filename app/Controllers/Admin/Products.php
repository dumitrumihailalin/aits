<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\ProductImageModel;
use App\Libraries\Activity;

class Products extends BaseController
{
    protected ProductModel $productModel;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $this->productModel = new ProductModel();
    }

    // ── List ─────────────────────────────────────────────
    public function index()
    {
        $search   = $this->request->getGet('search') ?? '';
        $status   = $this->request->getGet('status') ?? 'all';
        $featured = $this->request->getGet('featured') ?? 'all';

        $builder = $this->productModel
            ->select('products.*, m.name as member_name')
            ->join('users m', 'm.id = products.member_id', 'left')
            ->orderBy('products.sort_order', 'ASC');

        if ($search) {
            $builder->groupStart()
                ->like('products.name', $search)
                ->orLike('products.slug', $search)
                ->groupEnd();
        }

        if ($status === 'active') {
            $builder->where('products.is_active', 1);
        } elseif ($status === 'inactive') {
            $builder->where('products.is_active', 0);
        }

        if ($featured === 'featured') {
            $builder->where('products.is_featured', 1);
        }

        $products = $builder->findAll();

        $counts = [
            'all'      => $this->productModel->countAllResults(),
            'active'   => $this->productModel->where('is_active', 1)->countAllResults(),
            'inactive' => $this->productModel->where('is_active', 0)->countAllResults(),
            'featured' => $this->productModel->where('is_featured', 1)->countAllResults(),
        ];

        return view('admin/products/index', [
            'title'    => 'Products',
            'products' => $products,
            'search'   => $search,
            'status'   => $status,
            'featured' => $featured,
            'counts'   => $counts,
        ]);
    }

    // ── Create form ──────────────────────────────────────
    public function create()
    {
        return view('admin/products/create', [
            'title' => 'Add Product',
        ]);
    }

    // ── Store ────────────────────────────────────────────
    public function store()
    {
        if (! $this->validate([
            'name'  => 'required|min_length[2]|max_length[255]',
            'price' => 'required|decimal',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors())->withInput();
        }

        $slug = url_title($this->request->getPost('name'), '-', true);

        $id = \Ramsey\Uuid\Uuid::uuid4()->toString();

        $this->productModel->insert([
            'id'                => $id,
            'member_id'         => Activity::currentMemberId(),
            'name'              => $this->request->getPost('name'),
            'slug'              => $slug,
            'description'       => $this->request->getPost('description'),
            'short_description' => $this->request->getPost('short_description'),
            'price'             => $this->request->getPost('price'),
            'base_price'        => $this->request->getPost('price'),
            'price_label'       => $this->request->getPost('price_label') ?? 'month',
            'icon'              => $this->request->getPost('icon') ?? 'bi-box-seam',
            'color'             => $this->request->getPost('color') ?? '#2898D0',
            'is_featured'       => $this->request->getPost('is_featured') ? 1 : 0,
            'is_active'         => $this->request->getPost('is_active') ? 1 : 0,
            'sort_order'        => $this->request->getPost('sort_order') ?? 0,
            'user_id'           => session()->get('user_id'),
        ]);

        Activity::log('product', $id, 'created', ['name' => [null, $this->request->getPost('name')]]);

        return redirect()->to(base_url('admin/products'))->with('success', 'Product created successfully.');
    }

    // ── Edit form ────────────────────────────────────────
    public function edit(string $id)
    {
        $product = $this->productModel->find($id);

        if (! $product) {
            return redirect()->to(base_url('admin/products'))->with('error', 'Product not found.');
        }

        $imageModel = new ProductImageModel();
        $history    = Activity::history('product', $id);

        return view('admin/products/edit', [
            'title'   => 'Edit Product',
            'product' => $product,
            'images'  => $imageModel->getByProduct($id),
            'history' => $history,
            'creator' => Activity::creatorName($history, $product['member_id'] ?? ($product['user_id'] ?? null)),
        ]);
    }

    // ── Update ───────────────────────────────────────────
    public function update(string $id)
    {
        if (! $this->validate([
            'name'  => 'required|min_length[2]|max_length[255]',
            'price' => 'required|decimal',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors())->withInput();
        }

        $product = $this->productModel->find($id);
        if (! $product) {
            return redirect()->to(base_url('admin/products'))->with('error', 'Product not found.');
        }

        $data = [
            'name'              => $this->request->getPost('name'),
            'description'       => $this->request->getPost('description'),
            'short_description' => $this->request->getPost('short_description'),
            'price'             => $this->request->getPost('price'),
            'base_price'        => $this->request->getPost('price'),
            'price_label'       => $this->request->getPost('price_label') ?? 'month',
            'icon'              => $this->request->getPost('icon') ?? 'bi-box-seam',
            'color'             => $this->request->getPost('color') ?? '#2898D0',
            'is_featured'       => $this->request->getPost('is_featured') ? 1 : 0,
            'is_active'         => $this->request->getPost('is_active') ? 1 : 0,
            'sort_order'        => $this->request->getPost('sort_order') ?? 0,
        ];
        $changes = Activity::diff($product, $data);
        unset($changes['base_price']); // mirrors price

        $this->productModel->update($id, $data);

        if ($changes) {
            Activity::log('product', $id, 'updated', $changes);
        }

        return redirect()->to(base_url('admin/products'))->with('success', 'Product updated successfully.');
    }

    // ── Delete ───────────────────────────────────────────
    public function delete(string $id)
    {
        $product = $this->productModel->find($id);

        if (! $product) {
            return redirect()->to(base_url('admin/products'))->with('error', 'Product not found.');
        }

        // Delete all associated images from disk
        $imageModel = new ProductImageModel();
        foreach ($imageModel->getByProduct($id) as $img) {
            $this->deleteImageFiles($id, $img['filename']);
        }
        $imageModel->where('product_id', $id)->delete();

        $this->productModel->delete($id);

        return redirect()->to(base_url('admin/products'))->with('success', 'Product deleted.');
    }

    // ── Upload image ─────────────────────────────────────
    public function uploadImage(string $productId)
    {
        $product = $this->productModel->find($productId);
        if (! $product) {
            return redirect()->to(base_url('admin/products'))->with('error', 'Product not found.');
        }

        $file = $this->request->getFile('image');

        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Invalid file upload.');
        }

        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (! in_array($file->getMimeType(), $allowed, true)) {
            return redirect()->back()->with('error', 'Only JPG, PNG, and WebP images are allowed.');
        }

        if ($file->getSizeByUnit('mb') > 10) {
            return redirect()->back()->with('error', 'Image must be under 10 MB.');
        }

        $ext      = strtolower($file->getExtension());
        $filename = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $tempPath = $file->getTempName();

        try {
            $this->processImage($tempPath, $productId, $filename);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Image processing failed: ' . $e->getMessage());
        }

        $imageModel = new ProductImageModel();
        $count      = $imageModel->where('product_id', $productId)->countAllResults();

        $imageModel->insert([
            'product_id' => $productId,
            'filename'   => $filename,
            'is_primary' => $count === 0 ? 1 : 0,
            'sort_order' => $count,
        ]);

        Activity::log('product', $productId, 'image_added', ['file' => $file->getClientName()]);

        return redirect()->to(base_url('admin/products/edit/' . $productId))
                         ->with('success', 'Image uploaded successfully.');
    }

    // ── Set primary image ─────────────────────────────────
    public function setPrimary(int $imageId)
    {
        $imageModel = new ProductImageModel();
        $image      = $imageModel->find($imageId);

        if (! $image) {
            return redirect()->back()->with('error', 'Image not found.');
        }

        $imageModel->where('product_id', $image['product_id'])->set(['is_primary' => 0])->update();
        $imageModel->update($imageId, ['is_primary' => 1]);

        return redirect()->to(base_url('admin/products/edit/' . $image['product_id']))
                         ->with('success', 'Primary image updated.');
    }

    // ── Delete image ──────────────────────────────────────
    public function deleteImage(int $imageId)
    {
        $imageModel = new ProductImageModel();
        $image      = $imageModel->find($imageId);

        if (! $image) {
            return redirect()->back()->with('error', 'Image not found.');
        }

        $this->deleteImageFiles($image['product_id'], $image['filename']);
        $wasPrimary = (bool) $image['is_primary'];
        $imageModel->delete($imageId);
        Activity::log('product', $image['product_id'], 'image_deleted', ['file' => $image['filename']]);

        if ($wasPrimary) {
            $next = $imageModel->where('product_id', $image['product_id'])
                               ->orderBy('sort_order', 'ASC')
                               ->first();
            if ($next) {
                $imageModel->update($next['id'], ['is_primary' => 1]);
            }
        }

        return redirect()->to(base_url('admin/products/edit/' . $image['product_id']))
                         ->with('success', 'Image deleted.');
    }

    // ── Helpers ───────────────────────────────────────────

    private function processImage(string $sourcePath, string $productId, string $filename): void
    {
        $base = FCPATH . 'uploads/products/' . $productId . '/';

        foreach (['original', 'medium', 'thumb'] as $dir) {
            if (! is_dir($base . $dir)) {
                mkdir($base . $dir, 0755, true);
            }
        }

        // Original — copy as-is
        copy($sourcePath, $base . 'original/' . $filename);

        // Medium — resize to max 800px, maintain ratio, no upscale
        [$srcW, $srcH] = getimagesize($sourcePath);
        if ($srcW > 800 || $srcH > 800) {
            \Config\Services::image('gd')
                ->withFile($sourcePath)
                ->resize(800, 800, true, 'auto')
                ->save($base . 'medium/' . $filename);
        } else {
            copy($sourcePath, $base . 'medium/' . $filename);
        }

        // Thumb — 300×300 center crop
        \Config\Services::image('gd')
            ->withFile($sourcePath)
            ->fit(300, 300, 'center')
            ->save($base . 'thumb/' . $filename);
    }

    private function deleteImageFiles(string $productId, string $filename): void
    {
        $base = FCPATH . 'uploads/products/' . $productId . '/';
        foreach (['original', 'medium', 'thumb'] as $dir) {
            $path = $base . $dir . '/' . $filename;
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
