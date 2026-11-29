package com.naylaaisyah.traveloapp.util

import android.content.Context
import android.content.Intent
import android.net.Uri
import com.naylaaisyah.traveloapp.BuildConfig

/**
 * Public legal pages hosted by the backend, so the text can change without
 * shipping a new app build.
 *
 * The traveller must be able to read the terms and the privacy policy before
 * agreeing to them at sign-up, and later from Help & support.
 */
object LegalLinks {

    fun terms(lang: String? = null): String = url("terms", lang)

    fun privacy(lang: String? = null): String = url("privacy", lang)

    fun open(context: Context, url: String) {
        context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
    }

    /**
     * Builds an absolute URL from the configured API base. A trailing slash on
     * the base must not produce a double slash; a blank language is dropped.
     */
    fun url(path: String, lang: String? = null): String {
        val base = BuildConfig.BASE_URL.trimEnd('/')
        val language = lang?.trim()?.takeIf { it.isNotEmpty() }

        return if (language == null) {
            "$base/$path"
        } else {
            "$base/$path?lang=$language"
        }
    }
}
