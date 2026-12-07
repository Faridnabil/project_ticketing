<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('dashboard.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateFoto(Request $request, $id) : RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif',
        ]);

        if ($validator->fails()) {
            return Redirect::route('profile.edit')->withErrors($validator)->withInput();
        }


        $file = $request->file('photo');
        if ($file && file_exists($file)) {
            $nama_file = time() . "-" . $file->getClientOriginalName();
            $folder = 'Foto';
            $file->move($folder, $nama_file);
            $path = $folder . "/" . $nama_file;
            // Hapus foto lama jika ada
            $data = User::where('id', $id)->first();
            if ($data && !empty($data->photo) && file_exists(public_path($data->photo))) {
                File::delete(public_path($data->photo));
            }
        } else {
            $path = $request->pathFile;
        }
        User::where("id", "$id")->update([
           'photo' => $path,
        ]);

        return Redirect::route('profile.edit')->with('data', 'photo');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
