export default function Topbar() {
  return (
    <header className="flex items-center justify-between border-b bg-white px-6 py-3">
      <span className="text-sm font-medium text-gray-500">Trang quản trị E-Shop</span>
      <div className="flex items-center gap-3 text-sm">
        <span>Xin chào, <b>admin</b></span>
        <button className="btn-outline py-1">Đăng xuất</button>
      </div>
    </header>
  );
}
