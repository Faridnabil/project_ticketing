<?php

namespace App\Http\Controllers\SiakDev;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\Category;
use App\Models\CityOrRegency;
use App\Models\Comment;
use App\Models\HistoryTicket;
use App\Models\Priority;
use App\Models\Province;
use App\Models\Status;
use App\Models\User;
use App\Notifications\NotificationDepartment;
use App\Notifications\NotificationPejabat;
use App\Notifications\NotificationSiakDev;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use App\Models\ActivityLog;

class TicketSiakDevController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Ticket::with('status', 'category', 'priority', 'helpdesk', 'koordinator', 'staffSubdit', 'siakDev', 'pejabat', 'province', 'cityOrRegency')
            ->where('level4', '!=', null);

        $hasExplicitFilter = $request->filled('tanggal_mulai') ||
            $request->filled('tanggal_selesai') ||
            $request->filled('category_id') ||
            $request->filled('level') ||
            $request->filled('priority_id') ||
            $request->filled('status_id') ||
            $request->filled('province_id') ||
            $request->filled('city_or_regency_id') ||
            $request->has('filter');

        $isDefaultToday = !$hasExplicitFilter;
        $todayStr = \Carbon\Carbon::now()->format('Y-m-d');
        $tanggalMulai = $isDefaultToday ? $todayStr : ($request->tanggal_mulai ?? null);
        $tanggalSelesai = $isDefaultToday ? $todayStr : ($request->tanggal_selesai ?? null);

        if (!empty($tanggalMulai) && !empty($tanggalSelesai)) {
            try {
                $startDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tanggalMulai)->startOfDay();
                $endDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tanggalSelesai)->endOfDay();
                $query->whereBetween('tickets.created_at', [$startDate, $endDate]);
            } catch (\Exception $e) {}
        } elseif (!empty($tanggalMulai)) {
            try {
                $query->where('tickets.created_at', '>=', \Carbon\Carbon::createFromFormat('Y-m-d', $tanggalMulai)->startOfDay());
            } catch (\Exception $e) {}
        } elseif (!empty($tanggalSelesai)) {
            try {
                $query->where('tickets.created_at', '<=', \Carbon\Carbon::createFromFormat('Y-m-d', $tanggalSelesai)->endOfDay());
            } catch (\Exception $e) {}
        }

        if ($request->filled('level') && $request->level !== 'all') {
            $query->where(function ($q) use ($request) {
                $q->where('level1', $request->level)
                    ->orWhere('level2', $request->level)
                    ->orWhere('level3', $request->level)
                    ->orWhere('level4', $request->level)
                    ->orWhere('level5', $request->level);
            });
        }

        $levels = Role::whereIn('name', ['Helpdesk', 'Koordinator', 'Staff Subdit', 'SIAK Dev', 'Pejabat'])->get();
        $categories = Category::all();
        if ($request->filled('category_id') && $request->category_id !== 'all') {
            $query->where('category_id', $request->category_id);
        }

        $priorities = Priority::all();
        if ($request->filled('priority_id') && $request->priority_id !== 'all') {
            $query->where('priority_id', $request->priority_id);
        }

        $statuses = Status::all();
        if ($request->filled('status_id') && $request->status_id !== 'all') {
            $query->where('status_id', $request->status_id);
        }

        if ($request->filled('province_id') && $request->province_id !== 'all') {
            $query->where('province_id', $request->province_id);
        }

        if ($request->filled('city_or_regency_id') && $request->city_or_regency_id !== 'all') {
            $query->where('city_or_regency_id', $request->city_or_regency_id);
        }

        if ($request->has('filter')) {
            $statusesToFilter = explode(',', $request->filter);
            $query->whereHas('status', function ($q) use ($statusesToFilter) {
                $q->whereIn('status_name', $statusesToFilter);
            });
        }

        $tickets = $query->orderByRaw("FIELD(priority_id, '4', '3', '2', '1')")->orderBy('id', 'desc')->get();
        $pejabatUsers = Role::where('name', 'Pejabat')->pluck('id')->toArray();
        $provinces = Province::all();
        $city_or_regencies = $request->filled('province_id') && $request->province_id !== 'all'
            ? CityOrRegency::where('province_id', $request->province_id)->get()
            : collect([]);

        return view('dashboard.siak-dev.ticket.index', compact(
            'tickets',
            'categories',
            'priorities',
            'statuses',
            'pejabatUsers',
            'levels',
            'provinces',
            'city_or_regencies',
            'isDefaultToday',
            'tanggalMulai',
            'tanggalSelesai'
        ));
    }

    public function getCities($provinceId)
    {
        $cities = CityOrRegency::with('province')
            ->where('province_id', $provinceId)
            ->get(['id', 'province_id', 'city_or_regency_name']);

        return response()->json($cities);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        if (!session()->has('filtered_url')) {
            session(['filtered_url' => url()->previous()]);
        }

        $ticket = Ticket::find($id);
        $priorities = Priority::all();
        $statuses = Status::all();
        $categories = Category::all();
        $provinces = Province::all();
        $city_or_regencies = CityOrRegency::where('province_id', $ticket->province_id)->get();


        $logs = HistoryTicket::with('status', 'category', 'priority', 'helpdesk', 'koordinator', 'staffSubdit', 'siakDev', 'pejabat', 'statusChangedBy')
            ->where('h_no_ticket', $ticket->no_ticket)
            ->orderBy('created_at', 'desc')
            ->get();

        // Add ActivityLog for a more granular timeline (CRUD actions)
        $activityLogs = ActivityLog::with('user')
            ->where(function($q) use ($ticket) {
                $q->where(function($sq) use ($ticket) {
                    $sq->where('model_type', Ticket::class)
                       ->where('model_id', $ticket->id);
                })->orWhere(function($sq) use ($ticket) {
                    $sq->where('model_type', Comment::class)
                       ->whereIn('model_id', Comment::where('ticket_id', $ticket->id)->pluck('id'));
                });
            })
            ->orderBy('created_at', 'desc')
            ->get();


        $comments = Comment::where('ticket_id', $id)
            ->with('user')
            ->get();

        return view(
            'dashboard.siak-dev.ticket.show',
            compact(
                'ticket',
                'logs',
                'activityLogs',
                'priorities',
                'statuses',
                'categories',
                'comments',
                'provinces',
                'city_or_regencies',
            )
        );
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ticket $ticket)
    {
        $priorities = Priority::all();
        $statuses = Status::all();
        $categories = Category::all();
        $provinces = Province::all();

        // Simpan URL sebelumnya hanya jika berasal dari halaman indeks
        if (!session()->has('first_url') || url()->previous() != url()->current()) {
            session(['first_url' => url()->previous()]);
        }

        // Fetch the city or regency for the selected province
        $city_or_regencies = CityOrRegency::where('province_id', $ticket->province_id)
            ->get();

        // Dapatkan ID untuk status yang diperlukan
        $selesaiStatusId = Status::where('status_name', 'Selesai')->value('id');
        $tertundaStatusId = Status::where('status_name', 'Tertunda')->value('id');
        $diterimaStatusId = Status::where('status_name', 'Diterima')->value('id');
        $bukaKembaliStatusId = Status::where('status_name', 'Buka Kembali')->value('id');

        $siakDevRoles = Role::where('name', 'SIAK Dev')
            ->pluck('id')
            ->toArray();

        return view(
            'dashboard.siak-dev.ticket.edit',
            compact(
                'ticket',
                'priorities',
                'statuses',
                'categories',
                'provinces',
                'city_or_regencies',
                'selesaiStatusId',
                'tertundaStatusId',
                'diterimaStatusId',
                'siakDevRoles',
                'bukaKembaliStatusId'
            )
        );
    }

    public function confirm(Ticket $ticket, Request $request)
    {
        // Simpan URL sebelumnya hanya jika berasal dari halaman indeks
        if (!session()->has('first_url') || url()->previous() != url()->current()) {
            session(['first_url' => url()->previous()]);
        }

        $priorities = Priority::all();
        $statuses = Status::all();
        $categories = Category::all();
        $provinces = Province::all();

        // Fetch the city or regency for the selected province
        $city_or_regencies = CityOrRegency::where('province_id', $ticket->province_id)->get();

        // Dapatkan ID untuk status yang diperlukan
        $selesaiStatusId = Status::where('status_name', 'Selesai')->value('id');
        $tertundaStatusId = Status::where('status_name', 'Tertunda')->value('id');
        $diterimaStatusId = Status::where('status_name', 'Diterima')->value('id');
        $bukaKembaliStatusId = Status::where('status_name', 'Buka Kembali')->value('id');

        return view(
            'dashboard.siak-dev.ticket.confirm',
            compact(
                'ticket',
                'priorities',
                'statuses',
                'categories',
                'provinces',
                'city_or_regencies',
                'selesaiStatusId',
                'tertundaStatusId',
                'diterimaStatusId',
                'bukaKembaliStatusId'
            )
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            // Ambil tiket yang akan diupdate
            $ticket = Ticket::findOrFail($id);

            $request->validate([
                'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png',
            ], [
                'attachments.*.mimes' => 'File yang diunggah harus berupa gambar dengan format JPG, JPEG, atau PNG.',
            ]);

            $validate = $request->all();

            // Ambil path lampiran yang ada di database
            $existingAttachments = json_decode($ticket->attachments, true) ?? [];

            // Ambil file yang dihapus dari request
            $removedAttachments = explode(',', $request->input('removed_attachments', ''));
            $remainingAttachments = array_filter($existingAttachments, function ($attachment) use ($removedAttachments) {
                return !in_array(str_replace('storage/', '', $attachment), $removedAttachments);
            });

            $newAttachments = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $namaFile = time() . "_" . $file->getClientOriginalName();
                    $filePath = $file->storeAs('public/foto/ticket-siakDev', $namaFile);
                    $newAttachments[] = str_replace('public/', '', $filePath);
                }
            }

            // Gabungkan file baru dengan file yang tersisa
            $attachments = array_merge($remainingAttachments, $newAttachments);
            $validate['attachments'] = json_encode($attachments);

            $oldNoTicket = $ticket->no_ticket;
            if (isset($request->category_id) && $ticket->category_id != $request->category_id) {
                $category = \App\Models\Category::find($request->category_id);
                $code = $category ? ($category->code ?? 'TICK') : 'TICK';
                
                $ticketDate = $ticket->created_at ? $ticket->created_at->format('Ymd') : \Carbon\Carbon::now()->format('Ymd');
                $prefix = $code . '-' . $ticketDate . '-';

                $lastTicket = Ticket::where('no_ticket', 'LIKE', $prefix . '%')
                    ->orderByRaw('CAST(SUBSTR(no_ticket, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
                    ->first();

                $newTicketIdNumber = $lastTicket ? intval(substr($lastTicket->no_ticket, strlen($prefix))) + 1 : 1;
                $newTicketId = $prefix . str_pad($newTicketIdNumber, 3, '0', STR_PAD_LEFT);

                while (Ticket::where('no_ticket', $newTicketId)->exists()) {
                    $newTicketIdNumber++;
                    $newTicketId = $prefix . str_pad($newTicketIdNumber, 3, '0', STR_PAD_LEFT);
                }

                $validate['no_ticket'] = $newTicketId;
            }

            $ticket->update($validate);

            if (isset($validate['no_ticket']) && $validate['no_ticket'] != $oldNoTicket) {
                // Update history agar histori yang lama tetap terkait dengan tiket ini
                DB::table('history_tickets')->where('h_no_ticket', $oldNoTicket)->update(['h_no_ticket' => $validate['no_ticket']]);
            }

            // Simpan data tiket sebelum diupdate ke tabel history_ticket
            DB::table('history_tickets')->insert([
                'h_no_ticket' => $ticket->no_ticket,
                'h_province_id' => $ticket->province_id,
                'h_city_or_regency_id' => $ticket->city_or_regency_id,
                'h_level1' => $ticket->level1,
                'h_level2' => $ticket->level2,
                'h_level3' => $ticket->level3,
                'h_level4' => $ticket->level4,
                'h_level5' => $ticket->level5,
                'h_priority_id' => $ticket->priority_id,
                'h_status_id' => $ticket->status_id,
                'h_category_id' => $ticket->category_id,
                'h_description' => $ticket->description,
                'h_attachments' => $ticket->attachments,
                'h_pic' => $ticket->pic,
                'h_jabatan' => $ticket->jabatan,
                'h_no_hp' => $ticket->no_hp,
                'h_created_by' => $ticket->created_by,
                'h_updated_by' => $ticket->updated_by,
                'created_at' => now(),
                'updated_at' => now(),
                'status_changedBy' => Auth::user()->id,
            ]);

            // ------ Notifikasi --------------
            // $statusId = $validate['status_id'];
            // $status = Status::findOrFail($statusId); // Asumsikan ada model Status yang memetakan id status ke nama status

            // // Ambil customer yang ditugaskan dari inputan
            // $customerId = $validate['customer'];
            // $customer = User::findOrFail($customerId);

            // $authenticatedUserName = Auth::user()->name;

            // if (in_array($status->status_name, ['Diterima', 'Proses'])) {
            //     // Ambil departemen yang ditugaskan dari inputan
            //     $assignedDepartmentId = $validate['assign_to'];
            //     $assignedDepartment = User::findOrFail($assignedDepartmentId);

            //     // Notifikasi untuk Customer
            //     $notificationDataForCustomer = [
            //         'name' => $authenticatedUserName,
            //         'body' => 'Tiket anda sudah diterima dan ditugaskan ke departemen: ' . $assignedDepartment->name,
            //         'thanks' => 'Terimakasih',
            //         'Text' => 'Tolong cek kembali',
            //         'Url' => url('/customer/myTicket'),
            //         'customer_id' => rand(1111, 9999),
            //     ];

            //     Notification::send($customer, new NotificationCustomer($notificationDataForCustomer));

            //     // Notifikasi untuk Departemen yang ditugaskan
            //     $assignedDepartmentUsers = User::role(['Department'])->where('id', $assignedDepartmentId)->get();

            //     $notificationDataForDepartment = [
            //         'name' => $authenticatedUserName,
            //         'body' => 'Tiket telah diberikan pada anda untuk dikerjakan ',
            //         'thanks' => 'Terimakasih',
            //         'Text' => 'Tolong cek kembali',
            //         'Url' => url('/department/assignedTicket'),
            //         'admin_id' => rand(1111, 9999),
            //     ];

            //     Notification::send($assignedDepartmentUsers, new NotificationDepartment($notificationDataForDepartment));
            // } elseif ($status->status_name == 'Selesai') {
            //     // Notifikasi untuk Customer bahwa tiket telah dikerjakan
            //     $notificationDataForCustomer = [
            //         'name' => $authenticatedUserName,
            //         'body' => 'Tiket anda sudah dikerjakan',
            //         'thanks' => 'Terimakasih',
            //         'Text' => 'Tolong cek hasilnya',
            //         'Url' => url('/customer/myTicket'),
            //         'customer_id' => rand(1111, 9999),
            //     ];

            //     Notification::send($customer, new NotificationCustomer($notificationDataForCustomer));
            // }

            // Update tiket dengan data baru
            $ticket->update($validate);

            DB::commit();
            return redirect(session('first_url', route('siakDev.ticket.index')))
            ->with('success', 'Tiket Berhasil Dirubah');
        } catch (\Throwable $th) {
            DB::rollBack();
            // dd($th->getMessage()); // Menampilkan pesan error untuk debugging
            return back()->with('error', $th->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ticket $ticket)
    {
        try {
            if (!$ticket) {
                // Jika principle tidak ditemukan, kembalikan pesan kesalahan
                return back()->with(['error' => 'Tiket Tidak ada.']);
            }

            $ticket->delete(); // Hapus principle
            return redirect()->route('siakDev.ticket.index')->with('success', 'Tiket Berhasil dihapus');
        } catch (\Throwable $th) {
            // Log activity
            return back()->with('error', 'Tiket gagal dihapus');
        }
    }

    public function store_comment(Request $request)
    {
        DB::beginTransaction();
        try {
            $comment = new Comment();
            $comment->ticket_id = $request->ticket_id;
            $comment->user_id = auth()->id();
            $comment->message = $request->message;
            $comment->created_at = now();
            $comment->updated_at = null;
            $comment->save();

            DB::commit();
            return redirect()->back()->with([
                'success' => 'Komen telah terbuat!',
                'new_comment_id' => $comment->id
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            return back()->with('error', 'Komentar anda tidak tersimpan!');
        }
    }

    public function update_comment(Request $request, $id)
    {
        // Cari komentar berdasarkan ID
        $comment = Comment::find($id);

        // Pastikan komentar ditemukan
        if (!$comment) {
            return redirect()->back()->with('error', 'Comment not found.');
        }

        // Cek apakah ticket_id yang diberikan ada dalam tabel tickets
        $ticket = Ticket::find($request->ticket_id);
        if (!$ticket) {
            return redirect()->back()->with('error', 'Ticket not found.');
        }

        // Perbarui atribut-atribut komentar
        $comment->ticket_id = $request->ticket_id;
        $comment->user_id = auth()->id();
        $comment->message = $request->message;
        $comment->save();

        return redirect()->back()->with('success', 'Comment updated successfully!');
    }

    public function status_ticket(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);

        $ticket->status_id = $request->status_id;
        if ($request->status_id == 4) {
            $ticket->completion_notes = $request->completion_notes;
        }

        $ticket->save();

        // Notifikasi Ke Pejabat
        // Notifikasi hanya ke pembuat tiket jika status diubah menjadi Selesai
        if ($request->status_id == 4) {
            \App\Services\TicketNotificationService::notifyCompleted($ticket, Auth::user());
        }


        // Simpan data tiket sebelum diupdate ke tabel history_ticket
        DB::table('history_tickets')->insert([
            'h_no_ticket' => $ticket->no_ticket,
            'h_province_id' => $ticket->province_id,
            'h_city_or_regency_id' => $ticket->city_or_regency_id,
            'h_level1' => $ticket->level1,
            'h_level2' => $ticket->level2,
            'h_level3' => $ticket->level3,
            'h_level4' => $ticket->level4,
            'h_level5' => $ticket->level5,
            'h_priority_id' => $ticket->priority_id,
            'h_status_id' => $ticket->status_id,
            'h_category_id' => $ticket->category_id,
            'h_description' => $ticket->description,
            'h_attachments' => $ticket->attachments,
            'h_pic' => $ticket->pic,
            'h_jabatan' => $ticket->jabatan,
            'h_no_hp' => $ticket->no_hp,
            'h_completion_notes' => $request->status_id == 4 ? $ticket->completion_notes : null,
            'created_at' => now(),
            'updated_at' => now(),
            'status_changedBy' => Auth::user()->id,
        ]);

        return redirect()->back()->with('success', 'Status Tiket telah diubah.');
    }

    public function send_ticket(Request $request, $id)
    {
        // Cari tiket berdasarkan ID
        $ticket = Ticket::findOrFail($id);

        // Update level2 dengan nilai dari request
        $ticket->level1 = $request->level1;
        $ticket->level2 = $request->level2;
        $ticket->level3 = $request->level3;
        $ticket->level4 = $request->level4;
        $ticket->level5 = $request->level5;

        // Simpan perubahan
        $ticket->save();

        // Notifikasi Pejabat (hanya role tujuan, mengecualikan pengirim)
        if ($request->level5) {
            \App\Services\TicketNotificationService::notifyForwarded($ticket, Auth::user(), 'Pejabat');
        }

        // Simpan data tiket sebelum diupdate ke tabel history_ticket
        DB::table('history_tickets')->insert([
            'h_no_ticket' => $ticket->no_ticket,
            'h_province_id' => $ticket->province_id,
            'h_city_or_regency_id' => $ticket->city_or_regency_id,
            'h_level1' => $ticket->level1,
            'h_level2' => $ticket->level2,
            'h_level3' => $ticket->level3,
            'h_level4' => $ticket->level4,
            'h_level5' => $ticket->level5,
            'h_priority_id' => $ticket->priority_id,
            'h_status_id' => $ticket->status_id,
            'h_category_id' => $ticket->category_id,
            'h_description' => $ticket->description,
            'h_attachments' => $ticket->attachments,
            'h_pic' => $ticket->pic,
            'h_jabatan' => $ticket->jabatan,
            'h_no_hp' => $ticket->no_hp,
            'created_at' => now(),
            'updated_at' => now(),
            'status_changedBy' => Auth::user()->id,
        ]);

        // Redirect kembali dengan pesan sukses
        return redirect()->back()->with('success', 'Pengajuan telah dikirim.');
    }
}
