package com.example.schoolos

import android.app.Application
import dagger.hilt.android.HiltAndroidApp

@HiltAndroidApp
class SchoolOSApp : Application() {
    override fun onCreate() {
        super.onCreate()
        // Initialization code here
    }
}
