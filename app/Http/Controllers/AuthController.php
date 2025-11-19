<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    private function loadUsers()
    {
        return json_decode(Storage::get("users.json"), true);
    }

    private function saveUsers($users)
    {
        Storage::put("users.json", json_encode($users, JSON_PRETTY_PRINT));
    }

    private function loadSessions()
    {
        return json_decode(Storage::get("sessions.json"), true);
    }

    private function saveSessions($sessions)
    {
        Storage::put("sessions.json", json_encode($sessions, JSON_PRETTY_PRINT));
    }

    // -------------------- REGISTER --------------------
    public function register(Request $request)
    {
        $users = $this->loadUsers();

        $users[] = [
            "id" => time(),
            "name" => $request->name,
            "email" => $request->email,
            "password" => $request->password
        ];

        $this->saveUsers($users);

        return response()->json([
            "message" => "User registered successfully",
            "user" => $request->all()
        ]);
    }

    // -------------------- READ USERS --------------------
    public function getUsers()
    {
        return response()->json($this->loadUsers());
    }

    // -------------------- LOGIN --------------------
    public function login(Request $request)
    {
        $users = $this->loadUsers();
        $sessions = $this->loadSessions();

        foreach ($users as $user) {
            if ($user["email"] == $request->email && $user["password"] == $request->password) {

                $token = base64_encode($user["id"] . '-' . time());

                $sessions[] = [
                    "token" => $token,
                    "user_id" => $user["id"],
                    "name" => $user["name"],
                    "email" => $user["email"]
                ];

                $this->saveSessions($sessions);

                return response()->json([
                    "message" => "Login successful",
                    "token" => $token
                ])->cookie("auth_token", $token, 60);
            }
        }

        return response()->json(["error" => "Invalid credentials"], 401);
    }

    // -------------------- DASHBOARD --------------------
    public function dashboard(Request $request)
    {
        $token = $request->cookie("auth_token");

        if (!$token) {
            return response()->json(["error" => "Unauthorized. Please login first."], 401);
        }

        $sessions = $this->loadSessions();

        foreach ($sessions as $session) {
            if ($session["token"] === $token) {
                return response()->json([
                    "message" => "Welcome to Dashboard",
                    "user_id" => $session["user_id"],
                    "name" => $session["name"],
                    "email" => $session["email"]
                ]);
            }
        }

        return response()->json(["error" => "Invalid session"], 401);
    }

    public function logout(Request $request)
    {
        $token = $request->cookie("auth_token");

        if (!$token) {
            return response()->json(["error" => "No active session found"], 401);
        }

        $sessions = $this->loadSessions();

        // Filter out the logged-in session
        $sessions = array_filter($sessions, function ($session) use ($token) {
            return $session["token"] !== $token;
        });

        // Re-index the array
        $sessions = array_values($sessions);

        $this->saveSessions($sessions);

        return response()->json([
            "message" => "Logout successful"
        ])->withoutCookie("auth_token");
    }
}
