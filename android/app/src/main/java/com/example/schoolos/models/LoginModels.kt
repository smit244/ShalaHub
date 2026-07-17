package com.example.schoolos.models

import com.google.gson.annotations.SerializedName

data class LoginRequest(
    @SerializedName("login_id") val loginId: String,
    @SerializedName("password") val pass: String
)

data class LoginResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("token") val token: String?,
    @SerializedName("message") val message: String?
)
