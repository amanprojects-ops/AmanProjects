package com.amanprojects.crm.core

import android.app.Dialog
import android.content.Context
import android.graphics.Color
import android.graphics.drawable.ColorDrawable
import android.view.LayoutInflater
import android.view.View
import android.view.Window
import android.view.animation.OvershootInterpolator
import android.widget.ImageView
import android.widget.ProgressBar
import android.widget.TextView
import androidx.core.content.ContextCompat
import com.amanprojects.crm.R
import com.google.android.material.button.MaterialButton

/**
 * Native Material 3 SweetAlert-style modal dialogs (Success, Error, Warning, Confirm, Info, Loading).
 */
object SweetDialog {

    enum class Type { SUCCESS, ERROR, WARNING, INFO, CONFIRM }

    fun success(context: Context, title: String, message: String, onOk: (() -> Unit)? = null) {
        show(context, Type.SUCCESS, title, message, "OK", null, false, onOk, null)
    }

    fun error(context: Context, title: String, message: String, onOk: (() -> Unit)? = null) {
        show(context, Type.ERROR, title, message, "OK", null, false, onOk, null)
    }

    fun warning(context: Context, title: String, message: String, onOk: (() -> Unit)? = null) {
        show(context, Type.WARNING, title, message, "Got it", null, false, onOk, null)
    }

    fun info(context: Context, title: String, message: String, onOk: (() -> Unit)? = null) {
        show(context, Type.INFO, title, message, "OK", null, false, onOk, null)
    }

    fun confirm(
        context: Context,
        title: String,
        message: String,
        confirmText: String = "Confirm",
        cancelText: String = "Cancel",
        isDestructive: Boolean = false,
        onConfirm: () -> Unit
    ) {
        show(context, Type.CONFIRM, title, message, confirmText, cancelText, isDestructive, onConfirm, null)
    }

    fun loading(context: Context, message: String = "Please wait..."): Dialog {
        val dialog = Dialog(context)
        dialog.requestWindowFeature(Window.FEATURE_NO_TITLE)
        val view = LayoutInflater.from(context).inflate(R.layout.dialog_sweet_alert, null)
        dialog.setContentView(view)
        dialog.setCancelable(false)
        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        view.findViewById<ImageView>(R.id.sweetIcon).visibility = View.GONE
        view.findViewById<ProgressBar>(R.id.sweetProgress).visibility = View.VISIBLE
        view.findViewById<View>(R.id.sweetIconContainer).setBackgroundResource(R.drawable.bg_circle_indigo_soft)
        view.findViewById<TextView>(R.id.sweetTitle).text = message
        view.findViewById<View>(R.id.sweetMessageScroll).visibility = View.GONE
        view.findViewById<View>(R.id.sweetButtonRow).visibility = View.GONE

        dialog.show()
        UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 320, widthFraction = 0.78f)
        return dialog
    }

    private fun show(
        context: Context,
        type: Type,
        title: String,
        message: String,
        confirmText: String,
        cancelText: String?,
        isDestructive: Boolean,
        onConfirm: (() -> Unit)?,
        onCancel: (() -> Unit)?
    ) {
        val dialog = Dialog(context)
        dialog.requestWindowFeature(Window.FEATURE_NO_TITLE)
        val view = LayoutInflater.from(context).inflate(R.layout.dialog_sweet_alert, null)
        dialog.setContentView(view)
        dialog.setCancelable(true)
        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        val iconContainer = view.findViewById<View>(R.id.sweetIconContainer)
        val icon = view.findViewById<ImageView>(R.id.sweetIcon)
        val progress = view.findViewById<ProgressBar>(R.id.sweetProgress)
        val titleTv = view.findViewById<TextView>(R.id.sweetTitle)
        val msgTv = view.findViewById<TextView>(R.id.sweetMessage)
        val btnConfirm = view.findViewById<MaterialButton>(R.id.sweetBtnConfirm)
        val btnCancel = view.findViewById<MaterialButton>(R.id.sweetBtnCancel)

        progress.visibility = View.GONE
        icon.visibility = View.VISIBLE

        when (type) {
            Type.SUCCESS -> {
                iconContainer.setBackgroundResource(R.drawable.bg_circle_emerald_soft)
                icon.setImageResource(R.drawable.ic_check_circle)
                icon.setColorFilter(ContextCompat.getColor(context, R.color.status_success))
                btnConfirm.setBackgroundColor(ContextCompat.getColor(context, R.color.status_success))
            }
            Type.ERROR -> {
                iconContainer.setBackgroundResource(R.drawable.bg_circle_rose_soft)
                icon.setImageResource(R.drawable.ic_error)
                icon.setColorFilter(ContextCompat.getColor(context, R.color.status_danger))
                btnConfirm.setBackgroundColor(ContextCompat.getColor(context, R.color.status_danger))
            }
            Type.WARNING -> {
                iconContainer.setBackgroundResource(R.drawable.bg_circle_amber_soft)
                icon.setImageResource(R.drawable.ic_warning)
                icon.setColorFilter(ContextCompat.getColor(context, R.color.status_warning))
                btnConfirm.setBackgroundColor(ContextCompat.getColor(context, R.color.status_warning))
            }
            Type.INFO -> {
                iconContainer.setBackgroundResource(R.drawable.bg_circle_indigo_soft)
                icon.setImageResource(R.drawable.ic_info)
                icon.setColorFilter(ContextCompat.getColor(context, R.color.brand_primary))
                btnConfirm.setBackgroundColor(ContextCompat.getColor(context, R.color.brand_primary))
            }
            Type.CONFIRM -> {
                if (isDestructive) {
                    iconContainer.setBackgroundResource(R.drawable.bg_circle_rose_soft)
                    icon.setImageResource(R.drawable.ic_delete)
                    icon.setColorFilter(ContextCompat.getColor(context, R.color.status_danger))
                    btnConfirm.setBackgroundColor(ContextCompat.getColor(context, R.color.status_danger))
                } else {
                    iconContainer.setBackgroundResource(R.drawable.bg_circle_indigo_soft)
                    icon.setImageResource(R.drawable.ic_info)
                    icon.setColorFilter(ContextCompat.getColor(context, R.color.brand_primary))
                    btnConfirm.setBackgroundColor(ContextCompat.getColor(context, R.color.brand_primary))
                }
            }
        }

        titleTv.text = title
        val msgScroll = view.findViewById<View>(R.id.sweetMessageScroll)
        if (message.isBlank()) {
            msgScroll.visibility = View.GONE
        } else {
            msgScroll.visibility = View.VISIBLE
            msgTv.text = message
            // Left-align multi-line bullet lists (e.g. Service Features, CMS Summary) for crisp readability
            val isList = message.contains("• ") || message.lines().size >= 4
            msgTv.gravity = if (isList) android.view.Gravity.START else android.view.Gravity.CENTER
        }

        btnConfirm.text = confirmText
        btnConfirm.setOnClickListener {
            dialog.dismiss()
            onConfirm?.invoke()
        }

        if (cancelText != null) {
            btnCancel.visibility = View.VISIBLE
            btnCancel.text = cancelText
            btnCancel.setOnClickListener {
                dialog.dismiss()
                onCancel?.invoke()
            }
        } else {
            btnCancel.visibility = View.GONE
        }

        // Bounce-in icon animation like SweetAlert2
        iconContainer.scaleX = 0.5f
        iconContainer.scaleY = 0.5f
        dialog.show()
        UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 420, widthFraction = 0.90f)
        iconContainer.animate()
            .scaleX(1f)
            .scaleY(1f)
            .setDuration(260)
            .setInterpolator(OvershootInterpolator(1.6f))
            .start()
    }
}
