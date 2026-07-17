package com.example.schoolos.data.remote

import com.example.schoolos.data.local.DataStoreManager
import kotlinx.coroutines.runBlocking
import okhttp3.Authenticator
import okhttp3.Request
import okhttp3.Response
import okhttp3.Route
import javax.inject.Inject

class AuthAuthenticator @Inject constructor(
    private val dataStoreManager: DataStoreManager
) : Authenticator {
    override fun authenticate(route: Route?, response: Response): Request? {
        // Here we handle 401 Unauthorized errors (Session Expiry)
        // For a real token refresh, we'd call the refresh endpoint synchronously here
        // If it fails, we clear the token.
        
        // As a placeholder, we'll clear the token to force logout
        runBlocking {
            dataStoreManager.clearJwtToken()
        }

        // Return null to stop retrying the request
        return null
    }
}
