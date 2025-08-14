<?php

namespace App\Http\Controllers;

use App\Models\User;
use Inertia\Inertia;
use Illuminate\Http\Request;

class UserController extends Controller
{
   public function index()
    {
        $usuarios = User::all();
        return Inertia::render('Usuarios', ['usuarios' => $usuarios]);
    }

    public function destroy($id)
    {
        User::findOrFail($id)->delete();
        return redirect()->route('usuarios.index')->with('success', 'Usuario eliminado.');
    }

    public function update(Request $request, $id)
    {
        $usuario = User::findOrFail($id);
        $usuario->update($request->validate([
            'name' => 'required|string',
            'email' => 'required|email',
        ]));

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado.');
    }
}
