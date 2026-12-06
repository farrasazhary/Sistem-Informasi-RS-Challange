export class AppError extends Error {
  /**
   * Error terstruktur untuk respons API yang konsisten.
   */
  constructor(statusCode, message, code = 'APP_ERROR', details = null) {
    super(message);
    this.statusCode = statusCode;
    this.code = code;
    this.details = details;
  }
}
