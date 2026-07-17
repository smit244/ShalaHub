package com.example.schoolos.repository

import com.example.schoolos.data.local.DataStoreManager
import com.example.schoolos.models.LoginRequest
import com.example.schoolos.models.LoginResponse
import com.example.schoolos.network.ApiService
import com.example.schoolos.utils.Resource
import kotlinx.coroutines.flow.first
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class AuthRepository @Inject constructor(
    private val apiService: ApiService,
    private val dataStoreManager: DataStoreManager
) {

    suspend fun login(loginId: String, pass: String): Resource<LoginResponse> {
        return try {
            val response = apiService.login(LoginRequest(loginId, pass))
            if (response.isSuccessful) {
                response.body()?.let {
                    if (it.success && it.token != null) {
                        dataStoreManager.saveJwtToken(it.token)
                        Resource.Success(it)
                    } else {
                        Resource.Error(it.message ?: "Invalid credentials")
                    }
                } ?: Resource.Error("Empty response")
            } else {
                Resource.Error("Error: ${response.code()}")
            }
        } catch (e: Exception) {
            Resource.Error("Couldn't reach the server. Check your internet connection.")
        }
    }

    suspend fun isLoggedIn(): Boolean {
        val token = dataStoreManager.jwtToken.first()
        return !token.isNullOrEmpty()
    }

    suspend fun logout() {
        dataStoreManager.clearJwtToken()
    }
}
