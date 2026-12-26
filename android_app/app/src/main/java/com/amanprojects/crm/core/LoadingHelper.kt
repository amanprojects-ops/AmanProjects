package com.amanprojects.crm.core

import android.view.View
import android.widget.TextView
import com.amanprojects.crm.R

/**
 * Guaranteed-visible, race-free page loader overlay helper.
 * Draws synchronously on top of all cards/FABs (alpha = 1f, bringToFront, translationZ = 32dp)
 * so fast API responses and reduced-animation devices never miss it, and hide() can never be overridden.
 */
object LoadingHelper {
    fun show(overlay: View?, message: String = "Loading...") {
        if (overlay == null) return
        overlay.animate().cancel()
        overlay.findViewById<TextView>(R.id.tvLoadingMessage)?.text = message
        overlay.alpha = 1f
        overlay.translationZ = 32f * overlay.resources.displayMetrics.density
        overlay.visibility = View.VISIBLE
        overlay.bringToFront()
        overlay.requestLayout()
        overlay.invalidate()
    }

    fun hide(overlay: View?) {
        if (overlay == null) return
        overlay.animate().cancel()
        overlay.visibility = View.GONE
        overlay.alpha = 1f
    }
}
