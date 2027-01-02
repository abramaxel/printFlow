<?php

namespace App\Livewire\Admin;

use Livewire\Component;

class NotificationBell extends Component
{
    public $notifications = [];
    public $unreadCount = 0;
    public $isOpen = false;

    protected $listeners = ['refreshNotifications' => '$refresh'];

    public function mount()
    {
        $this->loadNotifications();
    }

    public function loadNotifications()
    {
        $user = auth()->user();
        if (! $user) { $this->notifications = []; $this->unreadCount = 0; return; }
        $this->notifications = $user->notifications()->take(10)->get();
        $this->unreadCount = $user->unreadNotifications()->count();
    }

    public function toggleDropdown()
    {
        $this->isOpen = !$this->isOpen;
    }

    public function markAsRead($notificationId)
    {
        $notification = auth()->user()->notifications()->find($notificationId);
        $notification?->markAsRead();
        $this->loadNotifications();
    }

    public function markAllAsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();
        $this->loadNotifications();
    }

    public function render()
    {
        // P1: jangan percaya isi snapshot — selalu baca notifikasi milik user aktif.
        $this->loadNotifications();

        return view('livewire.admin.notification-bell');
    }
}